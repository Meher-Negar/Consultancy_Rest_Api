<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CountryController extends Controller
{
    /**
     * Display a listing of the countries.
     */
    public function index()
    {
        $searchTerm = request()->input('search');

        $countries = Country::query();

        if (!empty($searchTerm)) {
            $countries->where('name', 'like', "%{$searchTerm}%");
        }
        $countries = $countries->get(); // Execute query after applying filters

        return ResponseHelper::success(
            message: 'Countries fetched successfully',
            data: $countries,
            status: \Symfony\Component\HttpFoundation\Response::HTTP_OK,
        );
    }

    /**
     * Store a newly created country in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:countries,name',
        ]);
        $country = Country::create([
            'name' => $request->name,
        ]);
        return ResponseHelper::success(
            message: 'Country created successfully',
            data: $country,
            status: Response::HTTP_CREATED,
        );
    }

    /**
     * Display the specified country.
     */
    public function show($id)
    {
        $country = Country::findOrFail($id);
        return ResponseHelper::success(
            message: 'Country fetched successfully',
            data: $country,
            status: Response::HTTP_OK,
        );
    }

    /**
     * Update the specified country in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:countries,name,' . $id,
        ]);
        $country = Country::findOrFail($id);
        $country->update([
            'name' => $request->name,
        ]);
        return ResponseHelper::success(
            message: 'Country updated successfully',
            data: $country,
            status: Response::HTTP_OK,
        );
    }

    /**
     * Remove the specified country from storage.
     */
    public function destroy($id)
    {
        $user = request()->user();
        if (!$user || !$user->hasRole('admin')) {
            return ResponseHelper::error(
                message: 'You are not authorized to delete a country',
                status: Response::HTTP_FORBIDDEN,
                error: 'Unauthorized',
            );
        }
        $country = Country::findOrFail($id);
        $country->delete();
        return ResponseHelper::success(
            message: 'Country deleted successfully',
            data: null,
            status: Response::HTTP_NO_CONTENT,
        );
    }
}
