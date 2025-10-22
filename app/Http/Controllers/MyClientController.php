<?php

namespace App\Http\Controllers;

use App\Models\MyClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

class MyClientController extends Controller
{

    public function index()
    {
        $cached = Redis::get('my_clients_all');

        if ($cached) {
            return response()->json(json_decode($cached));
        }

        $clients = MyClient::whereNull('deleted_at')->get();
        Redis::set('my_clients_all', json_encode($clients));

        return response()->json($clients);
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:my_client,slug',
            'is_project' => 'in:0,1',
            'client_prefix' => 'required|string|max:4',
            'client_logo' => 'nullable|file|image|max:2048',
            'address' => 'nullable|string',
            'phone_number' => 'nullable|string',
            'city' => 'nullable|string',
        ]);

        if ($request->hasFile('client_logo')) {
            $path = $request->file('client_logo')->store('clients', 's3');
            $data['client_logo'] = Storage::disk('s3')->url($path);
        }

        $client = MyClient::create($data);

        Redis::set($client->slug, json_encode($client));

        return response()->json($client);
    }


    public function show($slug)
    {
        $cached = Redis::get($slug);

        if ($cached) {
            return response()->json(json_decode($cached));
        }

        $client = MyClient::where('slug', $slug)
            ->whereNull('deleted_at')
            ->firstOrFail();

        Redis::set($slug, json_encode($client));

        return response()->json($client);
    }

    public function update(Request $request, $slug)
    {
        $client = MyClient::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'name' => 'nullable|string',
            'city' => 'nullable|string',
            'client_logo' => 'nullable|file|image|max:2048',
        ]);

        if ($request->hasFile('client_logo')) {
            $path = $request->file('client_logo')->store('clients', 's3');
            $data['client_logo'] = Storage::disk('s3')->url($path);
        }

        $client->update($data);

        Redis::del($slug);
        Redis::set($slug, json_encode($client));

        return response()->json($client);
    }

    public function destroy($slug)
    {
        $client = MyClient::where('slug', $slug)->firstOrFail();
        $client->update(['deleted_at' => now()]);

        Redis::del($slug);

        return response()->json(['message' => 'Client soft-deleted']);
    }
}
