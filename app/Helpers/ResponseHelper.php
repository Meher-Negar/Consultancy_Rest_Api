<?php

namespace App\Helpers;

class ResponseHelper
{
    /**
     * Return a success response
     *
     * @param string $message
     * @param mixed $data
     * @param int $status
     * @return \Illuminate\Http\JsonResponse
     */
    public static function success(string $message = "", $data = [], int $status = 200)
    {
        $data = is_array($data) ? $data : (is_null($data) ? [] : $data);
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'error' => null,
        ], $status);
    }

    /**
     * Return an error response
     *
     * @param string $message
     * @param int $status
     * @param mixed $error
     * @return \Illuminate\Http\JsonResponse
     */
    public static function error(string $message = "", int $status = 500, $error = "Internal Server Error")
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'error' => $error, // String or array of validation errors
        ], $status);
    }
}