<?php

namespace App\Http\Controllers;

use App\Actions\RequestNameCorrection;
use App\Actions\SetCertificateName;
use App\Enums\NameRequestStatus;
use App\Support\CertificateName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CertificateNameController extends Controller
{
    /**
     * Saves the name at once while it is open, or asks an admin when it is locked.
     */
    public function update(Request $request, SetCertificateName $setName, RequestNameCorrection $requestCorrection): RedirectResponse
    {
        $request->merge(['certificate_name' => CertificateName::clean($request->input('certificate_name'))]);
        $name = $request->validate(['certificate_name' => CertificateName::rules()], CertificateName::messages())['certificate_name'];
        $user = $request->user();

        if ($user->canEditCertificateName()) {
            $setName($user, $name);

            return $this->done(__('Your name is saved.'));
        }

        if ($name === $user->certificateName()) {
            return $this->done(__('This is already your name.'));
        }

        $requestCorrection($user, $name);

        return $this->done(__('Sent. We check the new name and send you an email.'));
    }

    /**
     * The student changed their mind before an admin looked at it.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->nameRequests()->where('status', NameRequestStatus::Pending)->delete();

        return $this->done(__('Your request is cancelled.'));
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
