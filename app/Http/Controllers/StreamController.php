<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class StreamController extends Controller
{
    /**
     * Display the live stream view.
     */
    public function index()
    {
        return view('stream');
    }

    /**
     * Check the current stream status by querying MediaMTX API.
     *
     * Tries both v3 and v1 endpoints for compatibility.
     * Returns JSON: { status: 'online' | 'offline' }
     */
    public function status()
    {
        $endpoints = [
            'http://localhost:9997/v3/paths/list',   // MediaMTX v3 API
            'http://localhost:9997/v1/api/paths/list', // MediaMTX v1 API (legacy)
        ];

        foreach ($endpoints as $url) {
            try {
                $response = Http::timeout(2)->get($url);

                if ($response->successful()) {
                    $data = $response->json();

                    // ✅ Handle v3 format
                    if (isset($data['items'][0]['name'])) {
                        $isOnline = collect($data['items'])
                            ->where('name', 'padel_live')
                            ->where('ready', true)
                            ->isNotEmpty();

                        return response()->json([
                            'status' => $isOnline ? 'online' : 'offline',
                        ]);
                    }

                    // ✅ Handle v1 format (older MediaMTX)
                    if (isset($data['items']['padel_live'])) {
                        $isOnline = !empty($data['items']['padel_live']['publishers']);

                        return response()->json([
                            'status' => $isOnline ? 'online' : 'offline',
                        ]);
                    }
                }
            } catch (\Exception $e) {
                // Ignore connection or parsing errors and continue trying next endpoint
                continue;
            }
        }

        // ❌ If all endpoints failed
        return response()->json(['status' => 'offline']);
    }
}
