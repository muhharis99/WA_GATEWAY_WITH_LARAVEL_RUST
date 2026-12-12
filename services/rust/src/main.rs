use axum::{
    extract::State,
    http::{HeaderMap, StatusCode},
    routing::{get, post},
    Json, Router,
};
use reqwest::Client;
use serde::{Deserialize, Serialize};
use std::{env, net::SocketAddr, time::Duration};
use tower_http::trace::TraceLayer;
use tracing::{error, info};

#[derive(Clone)]
struct AppState {
    client: Client,
    relay_key: String,
    baileys_url: String,
    baileys_key: String,
}

#[derive(Deserialize)]
struct SendMessageRequest {
    session_id: String,
    to: String,
    message: String,
}

#[derive(Serialize)]
struct ErrorResponse {
    message: String,
}

async fn health() -> Json<serde_json::Value> {
    Json(serde_json::json!({ "status": "ok", "service": "rust-relay" }))
}

async fn send_message(
    State(state): State<AppState>,
    headers: HeaderMap,
    Json(payload): Json<SendMessageRequest>,
) -> Result<Json<serde_json::Value>, (StatusCode, Json<ErrorResponse>)> {
    let supplied_key = headers
        .get("x-relay-key")
        .and_then(|value| value.to_str().ok())
        .unwrap_or("");

    if supplied_key != state.relay_key {
        return Err((
            StatusCode::UNAUTHORIZED,
            Json(ErrorResponse {
                message: "Unauthorized".to_string(),
            }),
        ));
    }

    if payload.session_id.len() < 8
        || payload.session_id.len() > 80
        || payload.message.trim().is_empty()
        || payload.message.chars().count() > 4096
        || payload.to.trim().is_empty()
        || payload.to.len() > 24
    {
        return Err((
            StatusCode::UNPROCESSABLE_ENTITY,
            Json(ErrorResponse {
                message: "Invalid message payload".to_string(),
            }),
        ));
    }

    let endpoint = format!(
        "{}/v1/messages/send",
        state.baileys_url.trim_end_matches('/')
    );
    let response = state
        .client
        .post(endpoint)
        .header("x-internal-api-key", &state.baileys_key)
        .json(&serde_json::json!({
            "session_id": payload.session_id,
            "to": payload.to,
            "message": payload.message
        }))
        .send()
        .await
        .map_err(|err| {
            error!(error = %err, "Baileys service request failed");
            (
                StatusCode::BAD_GATEWAY,
                Json(ErrorResponse {
                    message: "Baileys service is unavailable".to_string(),
                }),
            )
        })?;

    let status = response.status();
    let body = response.json::<serde_json::Value>().await.unwrap_or_else(
        |_| serde_json::json!({ "message": "Invalid response from Baileys service" }),
    );

    if !status.is_success() {
        return Err((
            StatusCode::BAD_GATEWAY,
            Json(ErrorResponse {
                message: body
                    .get("message")
                    .and_then(|value| value.as_str())
                    .unwrap_or("Baileys rejected the message")
                    .to_string(),
            }),
        ));
    }

    Ok(Json(body))
}

#[tokio::main]
async fn main() {
    // Load the local .env file for native Windows/Linux runs.
    // Docker and production environments can still supply variables directly.
    let _ = dotenvy::dotenv();

    tracing_subscriber::fmt()
        .with_env_filter(env::var("RUST_LOG").unwrap_or_else(|_| "info".to_string()))
        .init();

    let relay_key = env::var("RUST_RELAY_KEY").expect("RUST_RELAY_KEY must be configured");
    let baileys_key = env::var("BAILEYS_API_KEY").expect("BAILEYS_API_KEY must be configured");
    let baileys_url =
        env::var("BAILEYS_URL").unwrap_or_else(|_| "http://127.0.0.1:3001".to_string());
    let port = env::var("PORT")
        .unwrap_or_else(|_| "3002".to_string())
        .parse::<u16>()
        .expect("PORT must be a valid TCP port");

    if relay_key.len() < 32 || baileys_key.len() < 32 {
        panic!("Internal API keys must contain at least 32 characters");
    }

    let client = Client::builder()
        .timeout(Duration::from_secs(25))
        .build()
        .expect("HTTP client could not be created");

    let state = AppState {
        client,
        relay_key,
        baileys_url,
        baileys_key,
    };
    let app = Router::new()
        .route("/health", get(health))
        .route("/v1/messages/send", post(send_message))
        .layer(TraceLayer::new_for_http())
        .with_state(state);

    let bind_address = env::var("BIND_ADDRESS").unwrap_or_else(|_| "0.0.0.0".to_string());
    let address = format!("{bind_address}:{port}")
        .parse::<SocketAddr>()
        .expect("BIND_ADDRESS and PORT must form a valid socket address");
    let listener = tokio::net::TcpListener::bind(address)
        .await
        .expect("TCP listener could not bind");

    info!(%address, "Rust relay listening");
    axum::serve(listener, app)
        .with_graceful_shutdown(async {
            let _ = tokio::signal::ctrl_c().await;
        })
        .await
        .expect("Rust relay server failed");
}
