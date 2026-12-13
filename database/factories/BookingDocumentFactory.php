<?php

namespace Database\Factories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingDocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'document_type' => 'aadhaar',
            'document_label' => 'Aadhaar Card / ID Proof',
            'file_path' => 'booking_documents/test.jpg',
            'original_name' => 'aadhaar.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
            'is_verified' => false,
            'verification_note' => null,
        ];
    }
}
