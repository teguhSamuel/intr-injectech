<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Book\StoreBookRequest;
use App\Http\Requests\Api\V1\Book\UpdateBookRequest;
use App\Repositories\BookRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private readonly BookRepository $bookRepository)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->bookRepository->paginate($request->all());

        return response()->json([
            'success' => true,
            'data' => $paginator->items(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
                'total_pages' => $paginator->lastPage(),
            ],
        ], 200);
    }

    public function show(string $id): JsonResponse
    {
        $book = $this->bookRepository->findById($id);

        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $book,
        ], 200);
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->bookRepository->create($request->validated());

        return response()->json([
            'success' => true,
            'data' => $book,
        ], 201);
    }

    public function update(UpdateBookRequest $request, string $id): JsonResponse
    {
        $book = $this->bookRepository->findById($id);

        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found',
            ], 404);
        }

        $updated = $this->bookRepository->update($book, $request->validated());

        return response()->json([
            'success' => true,
            'data' => $updated,
        ], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $book = $this->bookRepository->findById($id);

        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found',
            ], 404);
        }

        $this->bookRepository->delete($book);

        return response()->json(null, 204);
    }

    public function borrow(Request $request, string $id): JsonResponse
    {
        $result = $this->bookRepository->borrowBook($id, (int) $request->user()->id);

        return match ($result['status']) {
            'not_found' => response()->json([
                'success' => false,
                'message' => 'Book not found',
            ], 404),
            'out_of_stock' => response()->json([
                'success' => false,
                'message' => 'stok habis',
            ], 400),
            default => response()->json([
                'success' => true,
                'data' => [
                    'book' => $result['book'],
                    'borrowing' => $result['borrowing'],
                ],
            ], 200),
        };
    }

    public function returnBook(Request $request, string $id): JsonResponse
    {
        $result = $this->bookRepository->returnBook($id, (int) $request->user()->id);

        return match ($result['status']) {
            'not_found' => response()->json([
                'success' => false,
                'message' => 'Book not found',
            ], 404),
            'not_borrowed_by_user' => response()->json([
                'success' => false,
                'message' => 'You can only return a book that you borrowed',
            ], 403),
            default => response()->json([
                'success' => true,
                'data' => [
                    'book' => $result['book'],
                    'borrowing' => $result['borrowing'],
                ],
            ], 200),
        };
    }
}
