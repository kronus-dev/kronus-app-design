<?php

namespace App\Support;

use App\Models\MaterialRequest;

/**
 * The order being put together in "Novo pedido". It is a draft row in the
 * database whose id lives in the session, so moving between step 1, step 2
 * and "Adicionar material" never loses data.
 */
class RequestDraft
{
    public const SESSION_KEY = 'material_request_draft_id';

    public function __construct(private CurrentUser $user) {}

    public function current(): ?MaterialRequest
    {
        $id = session(self::SESSION_KEY);

        return $id ? MaterialRequest::drafts()->find($id) : null;
    }

    public function currentOrCreate(): MaterialRequest
    {
        if ($draft = $this->current()) {
            return $draft;
        }

        $draft = MaterialRequest::create([
            'requested_by_user_id' => $this->user->id,
            'requested_by_name' => $this->user->name,
        ]);

        session([self::SESSION_KEY => $draft->id]);

        return $draft;
    }

    public function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
