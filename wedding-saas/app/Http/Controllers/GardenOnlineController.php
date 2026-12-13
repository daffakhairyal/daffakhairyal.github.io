<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GardenOnlineController extends Controller
{
    private const PLAYER_TTL_SECONDS = 20;
    private const MAX_PLAYERS_PER_ROOM = 50;
    private const INVITE_TTL_SECONDS = 90;
    private const BOOTH_TTL_DAYS = 7;

    /**
     * Validate that a room slug corresponds to an active demo or published wedding invitation.
     */
    private function resolveRoomKey(string $slug): ?string
    {
        $clean = preg_replace('/[^a-zA-Z0-9\-_]/', '', $slug);
        if ($clean === '' || strlen($clean) > 120) {
            return null;
        }

        if (str_starts_with($clean, 'demo-')) {
            return $clean;
        }

        $inv = Invitation::with('package')->where('slug', $clean)->first();
        if (! $inv) {
            return null;
        }
        $isOwner = auth()->check() && auth()->id() === $inv->user_id;
        if ($inv->isPendingPayment() || (! $inv->is_published && ! $isOwner) || ! $inv->hasFeature('game_mode')) {
            return null;
        }

        return $inv->slug;
    }

    private function sanitizeSessionId(?string $sid): ?string
    {
        $clean = preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) $sid);
        if (strlen($clean) < 6 || strlen($clean) > 48) {
            return null;
        }

        return $clean;
    }

    private function sanitizeText(?string $text, int $max): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)));

        return Str::limit($clean, $max, '');
    }

    private function roomCacheKey(string $room): string
    {
        return "garden_room_v1:{$room}";
    }

    private function invitesCacheKey(string $room): string
    {
        return "garden_invites_v1:{$room}";
    }

    private function boothCacheKey(string $room, string $code): string
    {
        return "garden_booth_v1:{$room}:" . strtoupper($code);
    }

    /**
     * Real-time lightweight presence heartbeat:
     * updates caller's position/avatar/emote/chat and returns online peers + pending photobooth invites.
     */
    public function sync(Request $request, string $slug): JsonResponse
    {
        $room = $this->resolveRoomKey($slug);
        if (! $room) {
            return response()->json(['ok' => false, 'message' => 'Ruang taman tidak tersedia.'], 404);
        }

        $sid = $this->sanitizeSessionId($request->input('session_id'));
        if (! $sid) {
            return response()->json(['ok' => false, 'message' => 'Session ID tidak valid.'], 422);
        }

        $now = microtime(true);
        $name = $this->sanitizeText($request->input('name', 'Tamu Undangan'), 36) ?: 'Tamu Undangan';
        $avatar = $request->input('avatar') === 'female' ? 'female' : 'male';
        $dir = in_array($request->input('dir'), ['up', 'down', 'left', 'right'], true) ? $request->input('dir') : 'down';
        $x = max(32.0, min(1120.0, (float) $request->input('x', 576)));
        $y = max(32.0, min(864.0, (float) $request->input('y', 740)));
        $moving = (bool) $request->boolean('moving', false);

        $incomingChat = $request->has('chat') ? $this->sanitizeText($request->input('chat'), 60) : null;
        $incomingEmote = $request->has('emote') ? $this->sanitizeText($request->input('emote'), 12) : null;
        $boothCode = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string) $request->input('booth_code', '')));

        $roomKey = $this->roomCacheKey($room);
        $players = Cache::get($roomKey, []);
        if (! is_array($players)) {
            $players = [];
        }

        $prev = $players[$sid] ?? [];

        // Keep recent chat/emote for 6 seconds unless newly sent
        $chat = $prev['chat'] ?? '';
        $chatAt = (float) ($prev['chat_at'] ?? 0);
        if ($incomingChat !== null && $incomingChat !== '') {
            $chat = $incomingChat;
            $chatAt = $now;
        } elseif ($now - $chatAt > 6.5) {
            $chat = '';
        }

        $emote = $prev['emote'] ?? '';
        $emoteAt = (float) ($prev['emote_at'] ?? 0);
        if ($incomingEmote !== null && $incomingEmote !== '') {
            $emote = $incomingEmote;
            $emoteAt = $now;
        } elseif ($now - $emoteAt > 4.5) {
            $emote = '';
        }

        $players[$sid] = [
            'session_id' => $sid,
            'name' => $name,
            'avatar' => $avatar,
            'x' => round($x, 1),
            'y' => round($y, 1),
            'dir' => $dir,
            'moving' => $moving,
            'chat' => $chat,
            'chat_at' => $chatAt,
            'emote' => $emote,
            'emote_at' => $emoteAt,
            'booth_code' => $boothCode !== '' ? $boothCode : null,
            'last_seen' => $now,
        ];

        // Prune stale sessions
        foreach ($players as $id => $p) {
            if (! is_array($p) || ($now - (float) ($p['last_seen'] ?? 0)) > self::PLAYER_TTL_SECONDS) {
                unset($players[$id]);
            }
        }

        // Enforce room cap safely
        if (count($players) > self::MAX_PLAYERS_PER_ROOM) {
            uasort($players, fn ($a, $b) => ($b['last_seen'] ?? 0) <=> ($a['last_seen'] ?? 0));
            $players = array_slice($players, 0, self::MAX_PLAYERS_PER_ROOM, true);
        }

        Cache::put($roomKey, $players, now()->addMinutes(15));

        // Fetch incoming photobooth invites for this player
        $invKey = $this->invitesCacheKey($room);
        $allInvites = Cache::get($invKey, []);
        $myInvites = [];
        $changedInvites = false;
        if (is_array($allInvites)) {
            foreach ($allInvites as $iid => $inv) {
                if (! is_array($inv) || ($now - (float) ($inv['created_at'] ?? 0)) > self::INVITE_TTL_SECONDS) {
                    unset($allInvites[$iid]);
                    $changedInvites = true;
                    continue;
                }
                if (($inv['to_sid'] ?? '') === $sid) {
                    $myInvites[] = $inv;
                }
            }
            if ($changedInvites) {
                Cache::put($invKey, $allInvites, now()->addMinutes(10));
            }
        }

        // If player is inside an active photobooth session, return its live state too
        $activeBooth = null;
        if ($boothCode !== '' && strlen($boothCode) <= 12) {
            $activeBooth = Cache::get($this->boothCacheKey($room, $boothCode));
        }

        $others = [];
        foreach ($players as $id => $p) {
            if ($id === $sid) {
                continue;
            }
            $others[] = [
                'session_id' => $p['session_id'],
                'name' => $p['name'],
                'avatar' => $p['avatar'],
                'x' => $p['x'],
                'y' => $p['y'],
                'dir' => $p['dir'],
                'moving' => $p['moving'],
                'chat' => ($now - (float) ($p['chat_at'] ?? 0)) <= 6.5 ? ($p['chat'] ?? '') : '',
                'emote' => ($now - (float) ($p['emote_at'] ?? 0)) <= 4.5 ? ($p['emote'] ?? '') : '',
                'booth_code' => $p['booth_code'] ?? null,
            ];
        }

        return response()->json([
            'ok' => true,
            'online_count' => count($players),
            'players' => $others,
            'invites' => $myInvites,
            'active_booth' => $activeBooth,
        ]);
    }

    /**
     * Cleanly remove a guest when they close the game or navigate away.
     */
    public function leave(Request $request, string $slug): JsonResponse
    {
        $room = $this->resolveRoomKey($slug);
        $sid = $this->sanitizeSessionId($request->input('session_id'));
        if (! $room || ! $sid) {
            return response()->json(['ok' => true]);
        }

        $roomKey = $this->roomCacheKey($room);
        $players = Cache::get($roomKey, []);
        if (is_array($players) && isset($players[$sid])) {
            unset($players[$sid]);
            Cache::put($roomKey, $players, now()->addMinutes(15));
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Create or update a Photobooth session (works for inviting BOTH online & offline guests!).
     */
    public function upsertBoothSession(Request $request, string $slug): JsonResponse
    {
        $room = $this->resolveRoomKey($slug);
        if (! $room) {
            return response()->json(['ok' => false, 'message' => 'Ruang taman tidak ditemukan.'], 404);
        }

        $sid = $this->sanitizeSessionId($request->input('session_id'));
        if (! $sid) {
            return response()->json(['ok' => false, 'message' => 'Session tidak valid.'], 422);
        }

        $rawCode = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string) $request->input('code', '')));
        $code = ($rawCode !== '' && strlen($rawCode) >= 4 && strlen($rawCode) <= 12)
            ? $rawCode
            : strtoupper(Str::random(6));

        $hostName = $this->sanitizeText($request->input('host_name', 'Tamu Undangan'), 36) ?: 'Tamu Undangan';
        $hostAvatar = $request->input('host_avatar') === 'female' ? 'female' : 'male';
        $frameStyle = $request->input('frame_style') === 'strip' ? 'strip' : 'polaroid';
        $scene = in_array($request->input('scene'), ['garden', 'ballroom', 'twilight', 'cream'], true) ? $request->input('scene') : 'garden';
        $includeCouple = (bool) $request->boolean('include_couple', true);

        $rawParticipants = $request->input('participants', []);
        $participants = [];
        if (is_array($rawParticipants)) {
            foreach (array_slice($rawParticipants, 0, 4) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $pName = $this->sanitizeText($item['name'] ?? '', 36);
                if ($pName === '') {
                    continue;
                }
                $pKey = preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) ($item['key'] ?? Str::random(8)));
                $participants[] = [
                    'key' => $pKey ?: Str::random(8),
                    'name' => $pName,
                    'avatar' => ($item['avatar'] ?? 'male') === 'female' ? 'female' : 'male',
                    'status' => in_array($item['status'] ?? '', ['online', 'invited_offline', 'joined'], true)
                        ? $item['status']
                        : 'joined',
                    'sticker' => in_array($item['sticker'] ?? '', ['none', 'crown', 'glasses', 'heart', 'sparkle'], true)
                        ? $item['sticker']
                        : 'none',
                ];
            }
        }

        if ($participants === []) {
            $participants[] = [
                'key' => $sid,
                'name' => $hostName,
                'avatar' => $hostAvatar,
                'status' => 'online',
                'sticker' => 'none',
            ];
        }

        $booth = [
            'code' => $code,
            'host_sid' => $sid,
            'host_name' => $hostName,
            'host_avatar' => $hostAvatar,
            'frame_style' => $frameStyle,
            'scene' => $scene,
            'include_couple' => $includeCouple,
            'participants' => $participants,
            'updated_at' => now()->timestamp,
        ];

        Cache::put($this->boothCacheKey($room, $code), $booth, now()->addDays(self::BOOTH_TTL_DAYS));

        // Optional live push invite to a currently-online peer!
        $targetSid = $this->sanitizeSessionId($request->input('invite_target_sid'));
        if ($targetSid && $targetSid !== $sid) {
            $invKey = $this->invitesCacheKey($room);
            $invites = Cache::get($invKey, []);
            if (! is_array($invites)) {
                $invites = [];
            }
            $invId = Str::random(10);
            $invites[$invId] = [
                'id' => $invId,
                'from_sid' => $sid,
                'from_name' => $hostName,
                'from_avatar' => $hostAvatar,
                'to_sid' => $targetSid,
                'booth_code' => $code,
                'created_at' => microtime(true),
            ];
            Cache::put($invKey, $invites, now()->addMinutes(10));
        }

        return response()->json([
            'ok' => true,
            'booth' => $booth,
        ]);
    }

    /**
     * Fetch a saved Photobooth session by code (used when an offline guest opens ?booth=CODE
     * or an online guest accepts a live Photobooth invite).
     */
    public function showBoothSession(string $slug, string $code): JsonResponse
    {
        $room = $this->resolveRoomKey($slug);
        $cleanCode = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $code));
        if (! $room || $cleanCode === '') {
            return response()->json(['ok' => false, 'message' => 'Sesi photobooth tidak ditemukan.'], 404);
        }

        $booth = Cache::get($this->boothCacheKey($room, $cleanCode));
        if (! is_array($booth)) {
            return response()->json(['ok' => false, 'message' => 'Sesi photobooth sudah kedaluwarsa atau belum dibuat.'], 404);
        }

        return response()->json([
            'ok' => true,
            'booth' => $booth,
        ]);
    }

    /**
     * Join an existing Photobooth session as an online/arriving guest.
     */
    public function joinBoothSession(Request $request, string $slug, string $code): JsonResponse
    {
        $room = $this->resolveRoomKey($slug);
        $cleanCode = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $code));
        $sid = $this->sanitizeSessionId($request->input('session_id'));
        if (! $room || $cleanCode === '' || ! $sid) {
            return response()->json(['ok' => false, 'message' => 'Sesi photobooth tidak valid.'], 422);
        }

        $key = $this->boothCacheKey($room, $cleanCode);
        $booth = Cache::get($key);
        if (! is_array($booth)) {
            return response()->json(['ok' => false, 'message' => 'Sesi photobooth tidak ditemukan.'], 404);
        }

        $name = $this->sanitizeText($request->input('name', 'Tamu Undangan'), 36) ?: 'Tamu Undangan';
        $avatar = $request->input('avatar') === 'female' ? 'female' : 'male';
        $sticker = in_array($request->input('sticker'), ['none', 'crown', 'glasses', 'heart', 'sparkle'], true)
            ? $request->input('sticker')
            : 'none';

        $participants = is_array($booth['participants'] ?? null) ? $booth['participants'] : [];
        $updated = false;
        foreach ($participants as &$p) {
            if (($p['key'] ?? '') === $sid || strcasecmp((string) ($p['name'] ?? ''), $name) === 0) {
                $p['key'] = $sid;
                $p['name'] = $name;
                $p['avatar'] = $avatar;
                $p['status'] = 'joined';
                $updated = true;
                break;
            }
        }
        unset($p);

        if (! $updated && count($participants) < 4) {
            $participants[] = [
                'key' => $sid,
                'name' => $name,
                'avatar' => $avatar,
                'status' => 'joined',
                'sticker' => $sticker,
            ];
        }

        $booth['participants'] = $participants;
        $booth['updated_at'] = now()->timestamp;
        Cache::put($key, $booth, now()->addDays(self::BOOTH_TTL_DAYS));

        // Clear any pending invite for this booth & sid
        $invKey = $this->invitesCacheKey($room);
        $invites = Cache::get($invKey, []);
        if (is_array($invites)) {
            foreach ($invites as $iid => $inv) {
                if (($inv['to_sid'] ?? '') === $sid && ($inv['booth_code'] ?? '') === $cleanCode) {
                    unset($invites[$iid]);
                }
            }
            Cache::put($invKey, $invites, now()->addMinutes(10));
        }

        return response()->json([
            'ok' => true,
            'booth' => $booth,
        ]);
    }

    /**
     * Dismiss a pending live Photobooth invite.
     */
    public function dismissInvite(Request $request, string $slug): JsonResponse
    {
        $room = $this->resolveRoomKey($slug);
        $sid = $this->sanitizeSessionId($request->input('session_id'));
        $inviteId = preg_replace('/[^a-zA-Z0-9]/', '', (string) $request->input('invite_id', ''));

        if ($room && $sid && $inviteId !== '') {
            $invKey = $this->invitesCacheKey($room);
            $invites = Cache::get($invKey, []);
            if (is_array($invites) && isset($invites[$inviteId]) && ($invites[$inviteId]['to_sid'] ?? '') === $sid) {
                unset($invites[$inviteId]);
                Cache::put($invKey, $invites, now()->addMinutes(10));
            }
        }

        return response()->json(['ok' => true]);
    }
}
