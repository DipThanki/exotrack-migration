@extends('layouts.mail.app')
@section('content')
    <tr>
        <td style="padding: 30px 45px 10px 45px; font-family: 'Poppins', sans-serif; font-size: 15px; color: #333; line-height: normal;"
            width="550">Cher/Chère <strong>{{ @$user->first_name }} {{ @$user->last_name }},</strong></td>
    </tr>
    <tr>
        <td style="padding: 10px 45px 10px; font-family: 'Poppins', sans-serif; font-size: 14px; color: #333; line-height: normal;"
            width="550">Votre code de confirmation pour le mot de passe à usage unique est : <strong>{{ $otp }}</strong>
        </td>
    </tr>
    <tr>
        <td style="padding: 10px 45px 10px; font-family: 'Poppins', sans-serif; font-size: 14px; color: #333; line-height: normal;"
            width="550">⏳ Le code est valide pendant 10 minutes. Si vous ne l'avez pas demandé, vous pouvez simplement ignorer cet e-mail.
        </td>
    </tr>
    <tr>
        <td style="padding: 10px 45px 30px; font-family: 'Poppins', sans-serif; font-size: 14px; color: #333; line-height: normal;"
            width="550">Merci de faire partie de la communauté Cellule Fiscale !
        </td>
    </tr>
@endsection
