<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserPhoto;
use Illuminate\Http\Request;

/**
 * Serves a profile picture. WHO may see it is decided by the database
 * (Row-Level Security, database/sql/004_user_photos.sql): if the signed-in user
 * is not allowed to see that picture the row simply does not exist for them -> 404.
 */
class PhotoController extends Controller
{
    public function show(Request $request, User $user)
    {
        $photo = UserPhoto::find($user->id);
        abort_unless($photo, 404);

        $response = response(base64_decode($photo->data), 200, [
            'Content-Type' => $photo->mime,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag(md5($user->id.'-'.($photo->updated_at?->timestamp ?? 0)));
        $response->setPrivate();          // never cache in shared proxies: it is a personal picture
        $response->setMaxAge(3600);

        $response->isNotModified($request);   // turns the reply into a 304 when the browser already has this version

        return $response;
    }
}
