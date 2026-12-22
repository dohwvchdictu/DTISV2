<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function fetchOfficeData()
    {
        try {
            // Send GET request
            $response = app(ApiService::class)->http()->get('public/get-offices');

            // Check if the request was successful
            if ($response->successful()) {
                // Get the response data
                $data = $response->json();

                // Return the data or pass it to a view
                return response()->json([
                    'success' => true,
                    'data' => $data,
                ]);
            }

            // Handle failure response
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch data.',
                'status_code' => $response->status(),
            ], $response->status());
        } catch (\Exception $e) {
            // Handle exceptions
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ], 500);
        }
    }
}
