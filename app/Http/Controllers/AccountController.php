<?php

namespace App\Http\Controllers;

use App\Models\UserPhoto;
use App\Support\AvatarProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;

/** "My account" for every role: name, password and profile picture. */
class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $request->user()->update($data);

        return back()->with('success', __('Your name was updated.'));
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);
        $request->user()->update(['password' => $data['password']]);   // hashed by the model cast

        return back()->with('success', __('Your password was changed.'));
    }

    public function storePhoto(Request $request)
    {
        $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:min_width=200,min_height=200'],
        ], [
            'photo.uploaded' => __('The photo could not be uploaded. It may be too large (maximum 8 MB).'),
            'photo.max' => __('The photo may not be larger than 8 MB.'),
            'photo.mimes' => __('Please choose a JPG, PNG or WebP picture.'),
            'photo.dimensions' => __('The photo must be at least 200 x 200 pixels.'),
        ]);

        try {
            $jpeg = AvatarProcessor::process($request->file('photo')->getRealPath());
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $user = $request->user();
        DB::transaction(function () use ($user, $jpeg) {
            UserPhoto::updateOrCreate(
                ['user_id' => $user->id],
                ['mime' => 'image/jpeg', 'data' => base64_encode($jpeg), 'size_bytes' => strlen($jpeg)]
            );
            $user->forceFill(['photo_updated_at' => now()])->save();
        });

        return back()->with('success', __('Your profile photo was saved.'));
    }

    public function destroyPhoto(Request $request)
    {
        $user = $request->user();
        DB::transaction(function () use ($user) {
            UserPhoto::where('user_id', $user->id)->delete();
            $user->forceFill(['photo_updated_at' => null])->save();
        });

        return back()->with('success', __('Your profile photo was removed.'));
    }
}
