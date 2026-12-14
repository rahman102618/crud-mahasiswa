<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Request fetch/AJAX yang mengharapkan balasan JSON, bukan HTML penuh. */
    protected function mauJson(Request $request): bool
    {
        return $request->expectsJson()
            || $request->hasHeader('X-Nesa-Fetch')
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /**
     * Sukses editor: JSON rapi {status, message, redirect, data} untuk
     * fetch/AJAX; redirect + flash seperti semula untuk form biasa.
     */
    protected function balas(Request $request, string $tujuan, string $pesan, array $data = []): JsonResponse|RedirectResponse
    {
        if ($this->mauJson($request)) {
            return response()->json([
                'status' => 'ok',
                'message' => $pesan,
                'redirect' => $tujuan,
                'data' => $data,
            ]);
        }

        return redirect($tujuan)->with('pesan_sukses', $pesan);
    }
}
