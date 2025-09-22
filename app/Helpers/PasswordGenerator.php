<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class PasswordGenerator
{
    /**
     * Generate a strong password that meets validation requirements:
     * - At least 8 characters long
     * - Contains at least one uppercase letter (A-Z)
     * - Contains at least one lowercase letter (a-z)
     * - Contains at least one digit (0-9)
     * - Contains at least one special character
     *
     * @param int $length The length of the password (minimum 8)
     * @return string
     */
    public static function generate(int $length = 12): string
    {
        // Ensure minimum length of 8 characters
        $length = max(8, $length);
        
        // Define character sets
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $specialChars = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        // Ensure we have at least one character from each required set
        $password = '';
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)]; // At least one lowercase
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)]; // At least one uppercase
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];     // At least one number
        $password .= $specialChars[random_int(0, strlen($specialChars) - 1)]; // At least one special char
        
        // Fill the rest of the password length with random characters from all sets
        $allChars = $lowercase . $uppercase . $numbers . $specialChars;
        for ($i = 4; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }
        
        // Shuffle the password to randomize the position of required characters
        return str_shuffle($password);
    }
    
    /**
     * Generate a strong password without special characters
     * (meets the regex validation from ResetPassword: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/)
     *
     * @param int $length The length of the password (minimum 8)
     * @return string
     */
    public static function generateAlphanumeric(int $length = 12): string
    {
        // Ensure minimum length of 8 characters
        $length = max(8, $length);
        
        // Define character sets (no special characters)
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        
        // Ensure we have at least one character from each required set
        $password = '';
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)]; // At least one lowercase
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)]; // At least one uppercase
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];     // At least one number
        
        // Fill the rest of the password length with random characters from all sets
        $allChars = $lowercase . $uppercase . $numbers;
        for ($i = 3; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }
        
        // Shuffle the password to randomize the position of required characters
        return str_shuffle($password);
    }
    
    /**
     * Validate if a password meets strong password requirements
     *
     * @param string $password
     * @return bool
     */
    public static function isStrong(string $password): bool
    {
        return strlen($password) >= 8 &&
               preg_match('/[a-z]/', $password) &&     // Contains lowercase
               preg_match('/[A-Z]/', $password) &&     // Contains uppercase
               preg_match('/\d/', $password);          // Contains digit
    }
    
    /**
     * Validate if a password meets the regex requirements from ResetPassword
     *
     * @param string $password
     * @return bool
     */
    public static function meetsResetPasswordRequirements(string $password): bool
    {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/', $password) && strlen($password) >= 8;
    }
}
