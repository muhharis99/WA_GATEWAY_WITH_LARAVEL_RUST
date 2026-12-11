FROM rust:1.85-alpine AS build
RUN apk add --no-cache musl-dev
WORKDIR /app
COPY Cargo.toml ./
COPY src ./src
RUN cargo build --release

FROM alpine:3.21
RUN apk add --no-cache ca-certificates
WORKDIR /app
COPY --from=build /app/target/release/wa-gateway-relay /usr/local/bin/wa-gateway-relay
ENV PORT=3002
EXPOSE 3002
USER 10001:10001
CMD ["wa-gateway-relay"]