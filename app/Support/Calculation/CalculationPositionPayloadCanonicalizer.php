<?php

namespace App\Support\Calculation;

use Illuminate\Validation\ValidationException;

/**
 * Stellt validierte Kalkulationspositionen in der Reihenfolge des Requests wieder her
 * und ordnet sie über stabile Schlüssel (client_key, sonst id) zu.
 *
 * Laravel validated() kann bei excludeUnvalidatedArrayKeys Positionsschlüssel
 * umsortieren, wenn einzelne Positionen `id` weglassen und andere `id: null` senden.
 */
final class CalculationPositionPayloadCanonicalizer
{
    /**
     * @param  array<int|string, mixed>  $inputPositions
     * @param  array<int|string, mixed>  $validatedPositions
     * @return list<array<string, mixed>>
     */
    public function canonicalize(array $inputPositions, array $validatedPositions): array
    {
        $validated = [];
        foreach ($validatedPositions as $key => $position) {
            if (is_array($position)) {
                $validated[$key] = $position;
            }
        }

        $used = [];
        $canonical = [];
        $seenClientKeys = [];
        $seenIds = [];

        foreach ($inputPositions as $inputKey => $input) {
            if (! is_array($input)) {
                continue;
            }

            $errorIndex = is_numeric($inputKey) ? (int) $inputKey : count($canonical);
            $clientKey = $this->clientKey($input);
            $id = $this->id($input);

            if ($clientKey !== null) {
                if (isset($seenClientKeys[$clientKey])) {
                    throw ValidationException::withMessages([
                        "positions.{$errorIndex}.client_key" => 'Doppelter client_key im Payload.',
                    ]);
                }
                $seenClientKeys[$clientKey] = true;
            }

            if ($id !== null) {
                if (isset($seenIds[$id])) {
                    throw ValidationException::withMessages([
                        "positions.{$errorIndex}.id" => 'Doppelte Positions-ID im Payload.',
                    ]);
                }
                $seenIds[$id] = true;
            }

            $match = $this->matchValidatedKey(
                $validated,
                $used,
                $input,
                $inputKey,
                $clientKey,
                $id,
                $errorIndex,
            );
            $used[$match] = true;
            $canonical[] = $validated[$match];
        }

        if (count($used) !== count($validated)) {
            throw ValidationException::withMessages([
                'positions' => 'Positionsschlüssel sind unvollständig oder widersprüchlich.',
            ]);
        }

        return $canonical;
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $validated
     * @param  array<int|string, true>  $used
     * @param  array<string, mixed>  $input
     */
    private function matchValidatedKey(
        array $validated,
        array $used,
        array $input,
        int|string $inputKey,
        ?string $clientKey,
        ?int $id,
        int $errorIndex,
    ): int|string {
        $byClient = $clientKey === null ? null : $this->findUnused($validated, $used, function (array $candidate) use ($clientKey): bool {
            return $this->clientKey($candidate) === $clientKey;
        });
        $byId = $id === null ? null : $this->findUnused($validated, $used, function (array $candidate) use ($id): bool {
            return $this->id($candidate) === $id;
        });

        if ($byClient !== null && $byId !== null && $byClient !== $byId) {
            throw ValidationException::withMessages([
                "positions.{$errorIndex}.client_key" => 'Positions-ID und client_key widersprechen sich.',
            ]);
        }

        if ($byClient !== null) {
            $matchedId = $this->id($validated[$byClient]);
            if ($id !== null && $matchedId !== null && $matchedId !== $id) {
                throw ValidationException::withMessages([
                    "positions.{$errorIndex}.id" => 'Positions-ID und client_key widersprechen sich.',
                ]);
            }

            return $byClient;
        }

        if ($byId !== null) {
            $matchedClient = $this->clientKey($validated[$byId]);
            if ($clientKey !== null && $matchedClient !== null && $matchedClient !== $clientKey) {
                throw ValidationException::withMessages([
                    "positions.{$errorIndex}.client_key" => 'Positions-ID und client_key widersprechen sich.',
                ]);
            }

            return $byId;
        }

        if ($clientKey !== null || $id !== null) {
            throw ValidationException::withMessages([
                "positions.{$errorIndex}.client_key" => 'Positionsschlüssel fehlt oder ist unbekannt.',
            ]);
        }

        if (array_key_exists($inputKey, $validated) && ! isset($used[$inputKey])
            && $this->sameCommercialIdentity($input, $validated[$inputKey])
        ) {
            return $inputKey;
        }

        $identityMatches = [];
        foreach ($validated as $key => $candidate) {
            if (isset($used[$key])) {
                continue;
            }
            if ($this->sameCommercialIdentity($input, $candidate)) {
                $identityMatches[] = $key;
            }
        }

        if (count($identityMatches) === 1) {
            return $identityMatches[0];
        }

        if (count($identityMatches) > 1) {
            throw ValidationException::withMessages([
                "positions.{$errorIndex}.client_key" => 'Positionsschlüssel fehlt; die Zuordnung ist nicht eindeutig.',
            ]);
        }

        throw ValidationException::withMessages([
            "positions.{$errorIndex}" => 'Position konnte keinem validierten Eintrag zugeordnet werden.',
        ]);
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $validated
     * @param  array<int|string, true>  $used
     * @param  callable(array<string, mixed>): bool  $predicate
     */
    private function findUnused(array $validated, array $used, callable $predicate): int|string|null
    {
        foreach ($validated as $key => $candidate) {
            if (isset($used[$key])) {
                continue;
            }
            if ($predicate($candidate)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $candidate
     */
    private function sameCommercialIdentity(array $input, array $candidate): bool
    {
        $inputMethod = (string) ($input['calculation_method_key'] ?? $input['spot_method'] ?? '');
        $candidateMethod = (string) ($candidate['calculation_method_key'] ?? $candidate['spot_method'] ?? '');

        return (int) ($input['inventory_id'] ?? 0) === (int) ($candidate['inventory_id'] ?? 0)
            && (int) ($input['advertising_medium_id'] ?? 0) === (int) ($candidate['advertising_medium_id'] ?? 0)
            && ($inputMethod === '' || $candidateMethod === '' || $inputMethod === $candidateMethod);
    }

    /**
     * @param  array<string, mixed>  $position
     */
    private function clientKey(array $position): ?string
    {
        if (! isset($position['client_key']) || ! is_string($position['client_key'])) {
            return null;
        }

        $clientKey = trim($position['client_key']);

        return $clientKey === '' ? null : $clientKey;
    }

    /**
     * @param  array<string, mixed>  $position
     */
    private function id(array $position): ?int
    {
        if (! array_key_exists('id', $position) || $position['id'] === null || $position['id'] === '') {
            return null;
        }

        if (! is_numeric($position['id'])) {
            return null;
        }

        $id = (int) $position['id'];

        return $id > 0 ? $id : null;
    }
}
