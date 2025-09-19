<?php
// ARQUIVO: app/Http/Controllers/WebhookController.php

namespace App\Http\Controllers;

use App\Jobs\ProcessPagSeguroWebhook;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function handle(Request $request)
    {
        // Despacha para uma fila para processamento em segundo plano
        // Isso garante que a resposta ao PagSeguro seja imediata
        ProcessPagSeguroWebhook::dispatch($request->all());

        return response()->json(['status' => 'ok'], 200);
    }
}
