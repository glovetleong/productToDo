<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BulkDeleteRequest;
use App\Http\Requests\Api\StoreProductRequest;
use App\Http\Resources\ProductCollection;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    #[OA\Get(
        path: '/api/products',
        operationId: 'listProducts',
        summary: 'List products with optional category filter and pagination',
        security: [['sanctum' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'category_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'status',      in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['enabled', 'disabled'])),
            new OA\Parameter(name: 'page',        in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'per_page',    in: 'query', required: false, schema: new OA\Schema(type: 'integer', maximum: 100)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated list of products'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function index(Request $request): ProductCollection
    {
        $perPage = min((int) $request->get('per_page', 15), 100);

        $query = Product::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->category_id);
        }

        if (in_array($request->status, ['enabled', 'disabled'])) {
            $query->where('enabled', $request->status === 'enabled');
        }

        return new ProductCollection($query->orderByDesc('id')->paginate($perPage));
    }

    #[OA\Post(
        path: '/api/products',
        operationId: 'createProduct',
        summary: 'Create a new product',
        security: [['sanctum' => []]],
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'category_id', 'price', 'stock', 'enabled'],
                properties: [
                    new OA\Property(property: 'name',        type: 'string',  example: 'Wireless Keyboard'),
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'description', type: 'string',  example: 'Ergonomic keyboard'),
                    new OA\Property(property: 'price',       type: 'number',  format: 'float', example: 49.99),
                    new OA\Property(property: 'stock',       type: 'integer', example: 100),
                    new OA\Property(property: 'enabled',     type: 'boolean', example: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Product created'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());
        $product->load('category');

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(
        path: '/api/products/{id}',
        operationId: 'getProduct',
        summary: 'Get product detail',
        security: [['sanctum' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Product detail'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function show(Product $product): ProductResource
    {
        $product->load('category');

        return new ProductResource($product);
    }

    #[OA\Delete(
        path: '/api/products/{id}',
        operationId: 'deleteProduct',
        summary: 'Soft-delete a product',
        security: [['sanctum' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Product deleted'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    #[OA\Delete(
        path: '/api/products',
        operationId: 'bulkDeleteProducts',
        summary: 'Bulk soft-delete products by IDs',
        security: [['sanctum' => []]],
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['ids'],
                properties: [
                    new OA\Property(property: 'ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1, 2, 3]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Products deleted'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function bulkDelete(BulkDeleteRequest $request): JsonResponse
    {
        $count = Product::whereIn('id', $request->validated('ids'))->delete();

        return response()->json(['message' => "{$count} product(s) deleted successfully."]);
    }
}
