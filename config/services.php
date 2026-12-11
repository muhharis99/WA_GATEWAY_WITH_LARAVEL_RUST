<?php
return [
'baileys'=>['url'=>env('BAILEYS_URL','http://127.0.0.1:3001'),'key'=>env('BAILEYS_API_KEY',''),'timeout'=>(int)env('BAILEYS_TIMEOUT',20)],
'rust_relay'=>['url'=>env('RUST_RELAY_URL','http://127.0.0.1:3002'),'key'=>env('RUST_RELAY_KEY',''),'timeout'=>(int)env('RUST_RELAY_TIMEOUT',30)],
];