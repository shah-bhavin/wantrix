<?php

namespace App\Livewire;

use App\Models\Conversation;
use Livewire\Component;

/** The green number next to "Inbox" in the sidebar. Updates by itself every 10 seconds. */
class UnreadBadge extends Component
{
    public function render()
    {
        return view('livewire.unread-badge', ['count' => Conversation::where('unread_count', '>', 0)->count()]);
    }
}
