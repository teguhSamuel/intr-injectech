<?php

namespace App\Repositories;

use App\Models\Book;
use App\Models\BookBorrowing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookRepository
{
    public function __construct(
        private readonly Book $model,
        private readonly BookBorrowing $borrowingModel
    ) {
    }

    public function paginate(array $params = []): LengthAwarePaginator
    {
        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = min(100, max(1, (int) ($params['limit'] ?? 10)));
        $search = trim((string) ($params['search'] ?? ''));

        $allowedSorts = ['title', 'published_year', 'created_at'];
        $sort = in_array($params['sort'] ?? '', $allowedSorts, true) ? $params['sort'] : 'created_at';
        $order = strtolower((string) ($params['order'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        $query = $this->model->newQuery();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%");
            });
        }

        return $query->orderBy($sort, $order)->paginate($limit, ['*'], 'page', $page);
    }

    public function findById(int|string $id): ?Book
    {
        return $this->model->newQuery()->find($id);
    }

    public function create(array $data): Book
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(Book $book, array $data): Book
    {
        $book->update($data);

        return $book->fresh();
    }

    public function delete(Book $book): bool
    {
        return (bool) $book->delete();
    }

    public function borrowBook(int|string $bookId, int $userId): array
    {
        return DB::transaction(function () use ($bookId, $userId) {
            $book = $this->model->newQuery()
                ->whereKey($bookId)
                ->lockForUpdate()
                ->first();

            if (! $book) {
                return ['status' => 'not_found'];
            }

            if ($book->stock <= 0) {
                return ['status' => 'out_of_stock'];
            }

            $book->decrement('stock', 1);

            $borrowing = $this->borrowingModel->newQuery()->create([
                'user_id' => $userId,
                'book_id' => $book->id,
                'borrowed_at' => now(),
                'returned_at' => null,
            ]);

            return [
                'status' => 'ok',
                'book' => $book->fresh(),
                'borrowing' => $borrowing,
            ];
        });
    }

    public function returnBook(int|string $bookId, int $userId): array
    {
        return DB::transaction(function () use ($bookId, $userId) {
            $book = $this->model->newQuery()
                ->whereKey($bookId)
                ->lockForUpdate()
                ->first();

            if (! $book) {
                return ['status' => 'not_found'];
            }

            $borrowing = $this->borrowingModel->newQuery()
                ->where('book_id', $book->id)
                ->where('user_id', $userId)
                ->whereNull('returned_at')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $borrowing) {
                return ['status' => 'not_borrowed_by_user'];
            }

            $borrowing->update([
                'returned_at' => now(),
            ]);

            $book->increment('stock', 1);

            return [
                'status' => 'ok',
                'book' => $book->fresh(),
                'borrowing' => $borrowing->fresh(),
            ];
        });
    }
}
