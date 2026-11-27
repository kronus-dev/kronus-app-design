<?php

namespace App\Enums;

enum MaterialRequestStatus: string
{
    /** In-progress order that has not been sent yet. Never shown in lists. */
    case Draft = 'draft';
    case Requested = 'requested';
    case Processing = 'processing';
    case Processed = 'processed';
    case Delivered = 'delivered';

    /**
     * The four statuses a sent order goes through, in order.
     *
     * @return list<self>
     */
    public static function workflow(): array
    {
        return [self::Requested, self::Processing, self::Processed, self::Delivered];
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Requested => 'Pedido',
            self::Processing => 'Em processamento',
            self::Processed => 'Processado',
            self::Delivered => 'Entregue',
        };
    }

    /** Label used under the 4-step progress bar. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Processing => 'Em proc.',
            default => $this->label(),
        };
    }

    public function badgeBackground(): string
    {
        return match ($this) {
            self::Draft, self::Requested => '#2E2F33',
            self::Processing => '#3A3420',
            self::Processed => '#3D2E22',
            self::Delivered => '#1F3529',
        };
    }

    public function badgeForeground(): string
    {
        return match ($this) {
            self::Draft, self::Requested => '#D4D6DA',
            self::Processing => '#F2DE9B',
            self::Processed => '#F4C9A2',
            self::Delivered => '#BFE6CE',
        };
    }

    /** 1-based position in the workflow (0 for drafts). */
    public function step(): int
    {
        $index = array_search($this, self::workflow(), true);

        return $index === false ? 0 : $index + 1;
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Draft => self::Requested,
            self::Requested => self::Processing,
            self::Processing => self::Processed,
            self::Processed => self::Delivered,
            self::Delivered => null,
        };
    }
}
