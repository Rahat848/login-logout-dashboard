<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Pest\Support\Str;

class authController extends Controller
{
    private $userFile = 'users.json';
    private $sessionFile = 'sessions.json';

    // register
    public function register(Request $request){

        $data = $request->only('name', 'email', 'password');

        if(!$data['name'] || !$data['email'] || !$data['password']){
            return response()->json([
                "success" => false,
                "message" => "All fields are required!"
            ], 401);
        }

        $users = $this->readUsers();

        foreach($users as $user){
            if(strtolower($user['email']) === strtolower($data['email'])){
                return response()->json([
                    "success" => false,
                    "message" => "User Already Exists!"
                ], 401);
            }
        }

        // Add user ID
        $data['id'] = time();

        // Hash Password
        $data['password'] = Hash::make($data['password']);

        $users[] = $data;

        $this->writeUsers($users);

        return response()->json([
            "success" => true,
            "message" => "User registration successful!"
        ], 200);

    }

    // login
    public function login(Request $request){
        $users = $this->readUsers();
        $sessions = $this->readSessions();

        foreach ($users as $user) {
            if ($user['email'] === $request->email && Hash::check($request->password, $user['password'])) {

                $token = Str::random(40);

                $sessions[] = [
                    "user_id" => $user['id'],
                    "token" => $token,
                    "created_at" => now()->toString()
                ];

                $this->writeSessions($sessions);

                return response()
                    ->json([
                        "success" => true,
                        "message" => "Login successful!"
                    ])
                    ->cookie("session_token", $token, 60);  // 60 minutes
            }
        }

        return response()->json([
            "success" => false,
            "message" => "Invalid email or password!"
        ], 401);
    }

    // dashboard
    public function dashboard(Request $request){

        $token = $request->cookie("session_token");

        if (!$token) {
            return response()->json([
                "success" => false,
                "message" => "You must login first!"
            ], 401);
        }

        $sessions = $this->readSessions();
        $users = $this->readUsers();

        foreach ($sessions as $session) {
            if ($session['token'] === $token) {

                foreach ($users as $user) {
                    if ($user['id'] === $session['user_id']) {

                        return response()->json([
                            "success" => true,
                            "message" => "Welcome to Dashboard!",
                            "user" => $user
                        ]);
                    }
                }
            }
        }

        return response()->json([
            "success" => false,
            "message" => "Invalid Session!"
        ], 401);
    }

    public function readAllUsers(){

        $users = $this->readUsers();

        return response()->json([
            "success" => true,
            "total" => count($users),
            "data" => $users
        ], 200);
    }

    // log-out
    public function logout(Request $request){

        $token = $request->cookie("session_token");

        $sessions = $this->readSessions();
        $newSessions = [];

        foreach ($sessions as $session) {
            if ($session['token'] !== $token) {
                $newSessions[] = $session;
            }
        }

        $this->writeSessions($newSessions);

        return response()
            ->json([
                "success" => true,
                "message" => "Logged out successfully!"
            ])
            ->withoutCookie("session_token");
    }

    // helper function 
    private function readUsers(){
        return json_decode(file_get_contents(base_path($this->userFile)), true) ?: [];
    }

    private function writeUsers($data){
        file_put_contents(base_path($this->userFile), json_encode($data, JSON_PRETTY_PRINT));
    }

    private function readSessions(){
        return json_decode(file_get_contents(base_path($this->sessionFile)), true) ?: [];
    }

    private function writeSessions($data){
        file_put_contents(base_path($this->sessionFile), json_encode($data, JSON_PRETTY_PRINT));
    }

}


