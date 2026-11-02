<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{conversation}', fn (User $user, Conversation $conversation) => $conversation->isVisibleTo($user));

Broadcast::channel('consultant.{id}', fn (User $user, int $id) => $user->role === 'consultant' && $user->consultant?->id === $id);
