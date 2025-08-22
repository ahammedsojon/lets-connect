<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Models\UnreadMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use function PHPUnit\Framework\isEmpty;

class MessageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $validator = Validator::make(request()->all(), [
                'chat_id' => 'required|exists:chats,id',
                'limit' => 'nullable|numeric|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }
            $validated = $validator->validated();

            $messages = Message::where('chat_id', $validated['chat_id'])->orderBy('created_at', 'desc')->paginate($validated['limit'] ?? 10);
            return response()->json(['success' => true, 'message' => 'Message created successfully.', 'data' => $messages], 200);

        }catch (\Exception $exception){
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong with message fetching.',
                'errors' => $exception->getMessage(),
            ], 500);
        }

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try{
            $validator = Validator::make($request->all(), [
                'chat_id' => 'required|exists:chats,id',
                'message' => 'required|string'
            ]);

            // Check if it fails
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get validated data
            $validated = $validator->validated();
            $validated['sender_id'] = Auth::id();

            $chat = Chat::with('members')->find($validated['chat_id']);
            if(!$chat){
                return response()->json(["message" => "Chat was not found"], 404);
            }
            $message = Message::create($validated);
            if($message){
                $unreadMessages = collect($chat['members'])->filter(fn ($member) => $member->member_id != Auth::id())
                    ->map(function ($member) use ($chat, $message) {
                        return [
                            'chat_id' => $chat->id,
                            'message_id' => $message->id,
                            'user_id' => $member['member_id'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    })->toArray();
                if(!empty($unreadMessages)){
                    UnreadMessage::insert($unreadMessages);
                }
            }
            return response()->json(['chat' => $message, 'message' => 'Message created successfully.'], 201);
        }catch (\Exception $exception){
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong with message creating.',
                'errors' => $exception->getMessage()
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
            $chat = Chat::with('members')->find($validated['chat_id']);
            if(!$chat){
                return response()->json(["message" => "Chat was not found"], 404);
            }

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
