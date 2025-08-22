<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\ChatMembers;
use App\Models\Message;
use App\Models\UnreadMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use function PHPUnit\Framework\isEmpty;

class ChatController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'keyword' => 'nullable|string|max:255',
                'limit' => 'nullable|integer|min:1',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validator error',
                    'errors' => $validator->errors()
                ], 422);
            }
            $validated = $validator->validated();
            $chats = Chat::with('members.user')
                ->withCount(['unreadMessages as unread_count' => function ($query) {
                    $query->where('user_id', Auth::id());
                }])
                ->when(isset($validated['keyword']), function ($query) use ($validated) {
                    $query->where('title', 'like', '%' . $validated['keyword'] . '%')
                        ->orWhereHas('members.user', function ($q) use ($validated) {
                            $q->where('name', 'like', '%' . $validated['keyword'] . '%');
                        });
                })
                ->where(function ($query) {
                    $query->where('owner_id', Auth::id())
                        ->orWhereHas('members.user', function($q) {
                            $q->where('id', Auth::id());
                        });
                })
                ->orderBy('id', 'desc')->paginate($validated['limit'] ?? 30);
            return response()->json([
                'success' => true,
                'message' => 'Chat fetched successfully.',
                'data' => $chats
            ], 200);
        } catch (\Exception $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong with chat fetching.',
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $validator = Validator::make($request->all(), [
                'title' => 'nullable|string|max:255',
                'icon' => 'nullable|string|max:255',
                'last_message' => 'nullable|string',
                'type' => 'required|string|in:single,group',
                'member_ids' => 'required|array',
                'member_ids.*' => 'integer|exists:users,id',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validator error',
                    'errors' => $validator->errors()
                ], 422);
            }
            $validated = $validator->validated();
            $validated['owner_id'] = Auth::id();
            $chat = Chat::create([
                'owner_id' => $validated['owner_id'],
                'title' => $validated['title'] ?? null,
                'icon' => $validated['icon'] ?? null,
                'last_message' => $validated['last_message'],
                'type' => $validated['type']
            ]);

            if ($chat) {

                $members = collect($validated['member_ids'])->map(function ($member_id) use ($chat) {
                    return [
                        'chat_id' => $chat->id,
                        'member_id' => $member_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->toArray();
                ChatMembers::insert($members);

                if ($validated['last_message']) {
                    $message = Message::create([
                        'chat_id' => $chat->id,
                        'sender_id' => $validated['owner_id'],
                        'message' => $validated['last_message'],
                    ]);

                    if($message){
                        $unreadMessages = collect($validated['member_ids'])->filter(fn ($member_id) => $member_id != Auth::id())
                        ->map(function ($member_id) use ($chat, $message) {
                            return [
                                'chat_id' => $chat->id,
                                'message_id' => $message->id,
                                'user_id' => $member_id,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        })->toArray();
                        if(!isEmpty($unreadMessages)){
                            UnreadMessage::insert($unreadMessages);
                        }
                    }
                }
            }

            DB::commit();
            return response()->json(['success' => false, 'message' => 'Chat created successfully.', 'data' => $chat,], 201);
        } catch (\Exception $exception) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong while creating chat.',
                'error' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * View messages.
     */
    public function view(Request $request)
    {
        try {
            $validator = Validator::make(request()->all(), [
                'chat_id' => 'required|exists:chats,id'
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }
            $validated = $validator->validated();
            UnreadMessage::where([
                'chat_id' => $validated['chat_id'],
                'user_id' => Auth::id()
            ])->delete();

            return response()->json([
                'success' => true,
                'message' => 'Message marked as read successfully.'
            ], 200);

        }catch (\Exception $exception){
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong with message view.',
                'errors' => $exception->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
