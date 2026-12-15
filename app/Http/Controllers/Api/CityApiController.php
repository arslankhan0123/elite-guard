<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\CityRepository;
use App\Traits\ApiResponser;
use Illuminate\Http\Request;

class CityApiController extends Controller
{
    use ApiResponser;
    protected $cityRepo;

    // Inject the repository via constructor
    public function __construct(CityRepository $cityRepo)
    {
        $this->cityRepo = $cityRepo;
    }

    /**
     * @OA\Get(
     *     path="/api/cities",
     *     summary="Get all cities from the City module",
     *     description="Returns active cities ordered by name. Pass ?all=1 to include inactive cities as well.",
     *     tags={"Cities"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="all",
     *         in="query",
     *         required=false,
     *         description="Set to 1 to include inactive cities",
     *         @OA\Schema(type="integer", example=0)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Cities fetched.",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="Success"),
     *             @OA\Property(property="message", type="string", example="Cities fetched."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="status", type="boolean", example=true),
     *                 @OA\Property(property="message", type="string", example="Cities retrieved successfully"),
     *                 @OA\Property(property="cities", type="array", @OA\Items(type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Calgary"),
     *                     @OA\Property(property="province", type="string", example="Alberta"),
     *                     @OA\Property(property="country", type="string", example="Canada"),
     *                     @OA\Property(property="status", type="boolean", example=true)
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        $cities = $this->cityRepo->getAllCities($request->boolean('all'));

        return $this->successResponse($cities, 'Cities fetched.');
    }
}
