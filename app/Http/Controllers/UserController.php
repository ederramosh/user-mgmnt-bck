<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User as UserModel;
use App\Models\Session;
use Illuminate\Support\Facades\Hash;
use App\Services\JWTService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class UserController extends Controller
{
    public function register(Request $request) {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100|min:3',
            'lastname' => 'required|string|max:100|min:3',
            'email' => 'required|email|max:100|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'sometimes|in:manager,user',
        ]);

        if($validator->fails()){
            return response()->json([
                'status'=>'validation_error',
                'message'=> $validator->errors()
            ],422);
        }

        try {
            
            $user = UserModel::create([
                'name' => $request->name,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role ?? 'user',
                'is_active' => true,
                'login_attempts' => 0,
            ]);

            return response()->json([
                'status'=>'success',
                'message'=>'User created successfully',
                'data'=> $user
            ], 201);
            
            
        } catch (\Exception $e) {
            return response()->json([
                'status'=>'database_error',
                'message'=> $e->getMessage()
            ],500);
        }
    }

    public function login(Request $request, JWTService $jwtService) {
        // Validando los datos del login
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email|max:100',
            'password' => 'required|string|min:8',
            'ip_public' => 'required|ip',
        ]);

        if($validator->fails()){
            return response()->json([
                'status'=>'validation_error',
                'message'=> $validator->errors()
            ],422);
        }

        try {
            
            $user = UserModel::where('email', $request->email)->first();
            
            if(!$user){
                return response()->json([
                    'status'=>'Invalid Credentials',
                    'message'=>'Invalid credentials'
                ],401);
            }

            //Verificar si user esta activo
            if(!$user->is_active){
                return response()->json([
                    'status'=>'inactive_user',
                    'message'=>'Inactive user'
                ],401);
            }

            //Verificar si la cuenta esta bloqueada por intentos fallidos
            if($user->login_attempts >= 3){
                return response()->json([
                    'status'=>'blocked_user',
                    'message'=>'Blocked user'
                ]);
            }

            //Verificar la constrasenia
            if(!Hash::check($request->password, $user->password)){
                $user->increment('login_attempts');
                $user->save();
                return response()->json([
                    'status'=>'Invalid Credentials',
                    'message'=>'Invalid credentials',
                    'attempts_remaining' => max(0, 3 - $user->login_attempts),
                ]);
            }

            //Resetear intentos de inicio de sesion
            $user->login_attempts = 0;
            $user->last_login = now();
            $user->save();

            //registrar session de localizacion
            $ipAddress = $request->ip_public;
            $geoData = $this->getGeolocation($ipAddress);

            //Registrar en la base de datos en la tabla session
            Session::create([
                'user_id' => $user->id,
                'ip_address' => $ipAddress,
                'country' => $geoData['country'],
                'city' => $geoData['city'],
                'created_at' => now(),
                'updated_at' => now()
            ]);


            //Generar token de autenticacion
            $tokenPayload = [
                'user_id' => $user->id,
                'email' => $user->email,
                'rol' => $user->role,
            ];
            
            $tokens = $jwtService -> generateTokenPair($tokenPayload);

            return response()->json([
                'status'=>'success',
                'message'=>'Login successful',
                'data' => $tokens,
            ],200);

        } catch (\Exception $e) {
            return response()->json([
                'status'=>'database_error',
                'message'=> $e->getMessage()
            ],500);
        }
    }

    private function getGeolocation($ipAddress)
    {
        try {

            $response = Http::timeout(5)->get("https://api.ipquery.io/{$ipAddress}");
            
            if($response->successful())
            {
                $data= $response->json();
                return [
                    'country' => $data['location']['country'] ?? null,
                    'city' => $data['location']['city'] ?? null,
                    'latitude' => $data['location']['latitude'] ?? null,
                    'longitude' => $data['location']['longitude'] ?? null
                ];
            }

        } catch (\Exception $e) {
            Log::warning('Error al obtener la geolocalizacion'. $e->getMessage());
        }
        return [
            'country' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null
        ];
    }

    public function listInfoUsers()
    {
        // listar todos los usuarios, omitiendo password
        $users = User::select('id','name','email','created_at','updated_at')->get();
        return response()->json($users);
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message'=>'User Not Found'], 404);
        }
        // Validar el request según campos que permites cambiar
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,'.$user->id,
            'password' => 'sometimes|string|min:6|confirmed',
        ]);
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        $user->update($data);
        return response()->json(['message'=>'User Updated Successfully','user'=>$user]);
    }

    public function destroy($id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message'=>'User Not Founded'], 404);
        }
        $user->delete();
        return response()->json(['message'=>'User Removed Successfully']);
    }

    public function stats()
    {
        $now = now();

        $dayAgo = $now->subDay();
        $weekAgo = now()->subWeek();
        $monthAgo = now()->subMonth();

        $daily = User::where('created_at', '>=', $dayAgo)->count();
        $weekly = User::where('created_at', '>=', $weekAgo)->count();
        $monthly = User::where('created_at', '>=', $monthAgo)->count();

        return response()->json([
            'daily' => $daily,
            'weekly' => $weekly,
            'monthly' => $monthly,
        ]);
    }
}
