<?php

declare(strict_types=1);

namespace App\Domain;

final class AppointmentStatus
{
    public const REQUESTED = 'scheduled';
    public const CONFIRMED = 'confirmed';
    public const ATTENDED = 'completed';
    public const CANCELLED = 'cancelled';
    public const NO_SHOW = 'no_show';

    private const ALIASES = [
        'solicitada' => self::REQUESTED,
        'confirmada' => self::CONFIRMED,
        'atendida' => self::ATTENDED,
        'cancelada' => self::CANCELLED,
        'no_asistio' => self::NO_SHOW,
        self::REQUESTED => self::REQUESTED,
        self::CONFIRMED => self::CONFIRMED,
        self::ATTENDED => self::ATTENDED,
        self::CANCELLED => self::CANCELLED,
        self::NO_SHOW => self::NO_SHOW,
    ];

    private const LABELS = [
        self::REQUESTED => 'Solicitada',
        self::CONFIRMED => 'Confirmada',
        self::ATTENDED => 'Atendida',
        self::CANCELLED => 'Cancelada',
        self::NO_SHOW => 'No asistió',
    ];

    private const TRANSITIONS = [
        self::REQUESTED => [self::CONFIRMED, self::CANCELLED],
        self::CONFIRMED => [self::ATTENDED, self::CANCELLED, self::NO_SHOW],
        self::ATTENDED => [],
        self::CANCELLED => [],
        self::NO_SHOW => [],
    ];

    public static function all(): array { return array_keys(self::LABELS); }

    public static function active(): array { return [self::REQUESTED, self::CONFIRMED]; }

    public static function final(): array { return [self::ATTENDED, self::CANCELLED, self::NO_SHOW]; }

    public static function normalize(string $status): string
    {
        return self::ALIASES[$status] ?? $status;
    }

    public static function exists(string $status): bool
    {
        return array_key_exists(self::normalize($status), self::LABELS);
    }

    public static function label(string $status): string
    {
        $normalized = self::normalize($status);
        return self::LABELS[$normalized] ?? ucfirst($status);
    }

    public static function allowedTransitions(string $status): array
    {
        $normalized = self::normalize($status);
        return self::TRANSITIONS[$normalized] ?? [];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array(self::normalize($to), self::allowedTransitions(self::normalize($from)), true);
    }

    public static function isFinal(string $status): bool
    {
        return in_array(self::normalize($status), self::final(), true);
    }

    public static function assertCanTransition(string $from, string $to): void
    {
        $fromNormalized = self::normalize($from);
        $toNormalized = self::normalize($to);

        if (!self::exists($toNormalized)) {
            throw new DomainException('El estado destino no es válido.');
        }

        if (self::isFinal($fromNormalized)) {
            throw new DomainException(
                'La cita ya está ' . mb_strtolower(self::label($fromNormalized)) . ' y no puede cambiar de estado.'
            );
        }

        if (!self::canTransition($fromNormalized, $toNormalized)) {
            throw new DomainException(
                'No se permite pasar de "' . self::label($fromNormalized) . '" a "' . self::label($toNormalized) . '".'
            );
        }
    }

}
