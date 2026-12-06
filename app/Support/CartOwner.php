<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use RuntimeException;

final class CartOwner
{
    public function __construct(
        public readonly ?int $userId = null,
        public readonly ?string $guestId = null,
    ) {
        if ($this->userId === null && ($this->guestId === null || $this->guestId === '')) {
            throw new RuntimeException('Login or send X-Guest-Id to use the cart.');
        }
    }

    public static function fromRequest(Request $request): self
    {
        /** @var User|null $user */
        $user = auth('api')->user();

        if ($user && $user->isCustomer()) {
            return new self(userId: (int) $user->id);
        }

        $guest = $request->header('X-Guest-Id', $request->input('guest_id'));
        $guest = is_string($guest) ? trim($guest) : '';

        if ($guest === '' || strlen($guest) > 64) {
            throw new RuntimeException('Login or send X-Guest-Id to use the cart.');
        }

        if (! preg_match('/^[A-Za-z0-9\-_.]+$/', $guest)) {
            throw new RuntimeException('Invalid X-Guest-Id.');
        }

        return new self(guestId: $guest);
    }

    public function isGuest(): bool
    {
        return $this->userId === null;
    }
}
