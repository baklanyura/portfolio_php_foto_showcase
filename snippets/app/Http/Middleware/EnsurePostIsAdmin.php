<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Http\Controllers\AdminController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class EnsurePostIsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);
        if ($validator->fails())
        {
            return  response()->json(['errors'=>$validator->errors()->all()], 422);
        }
        $user = User::where('email', $request->email)->first();
        if ($user) {
            if (Hash::check($request->password, $user->password)) {
                if(AdminController::isAdmin($user)){
                    return $next($request);
                } else {
                    $response = ["error" => "User do not have admin rights"];
                    return  response()->json($response, 422);
                }
            } else {
                $response = ["error" => "Password mismatch"];
                return  response()->json($response, 422);
            }
        } else {
            $response = ["error" =>'User does not exist'];
            return response()->json($response, 422);
        }
    }
}
