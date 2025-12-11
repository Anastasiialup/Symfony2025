<?php

namespace App\Service;

use App\Service\Validator\BookingFacilityValidator;
use App\Service\Validator\BookingValidator;
use App\Service\Validator\DormitoryValidator;
use App\Service\Validator\FacilityValidator;
use App\Service\Validator\MaintenanceRequestValidator;
use App\Service\Validator\PaymentValidator;
use App\Service\Validator\ReviewValidator;
use App\Service\Validator\RoomValidator;
use App\Service\Validator\StaffValidator;
use App\Service\Validator\StudentValidator;

/**
 * ValidatorService - Фасад, який централізує виклики всіх специфічних валідаторів.
 * Це дозволяє контролеру мати лише одну залежність для всіх валідаційних перевірок.
 */
class ValidatorService
{
    private BookingFacilityValidator $bookingFacilityValidator;
    private BookingValidator $bookingValidator;
    private DormitoryValidator $dormitoryValidator;
    private FacilityValidator $facilityValidator;
    private MaintenanceRequestValidator $maintenanceRequestValidator;
    private PaymentValidator $paymentValidator;
    private ReviewValidator $reviewValidator;
    private RoomValidator $roomValidator;
    private StaffValidator $staffValidator;
    private StudentValidator $studentValidator;

    public function __construct(
        BookingFacilityValidator $bookingFacilityValidator,
        BookingValidator $bookingValidator,
        DormitoryValidator $dormitoryValidator,
        FacilityValidator $facilityValidator,
        MaintenanceRequestValidator $maintenanceRequestValidator,
        PaymentValidator $paymentValidator,
        ReviewValidator $reviewValidator,
        RoomValidator $roomValidator,
        StaffValidator $staffValidator,
        StudentValidator $studentValidator
    ) {
        $this->bookingFacilityValidator = $bookingFacilityValidator;
        $this->bookingValidator = $bookingValidator;
        $this->dormitoryValidator = $dormitoryValidator;
        $this->facilityValidator = $facilityValidator;
        $this->maintenanceRequestValidator = $maintenanceRequestValidator;
        $this->paymentValidator = $paymentValidator;
        $this->reviewValidator = $reviewValidator;
        $this->roomValidator = $roomValidator;
        $this->staffValidator = $staffValidator;
        $this->studentValidator = $studentValidator;
    }

    /**
     * Валідація даних для створення/оновлення BookingFacility.
     */
    public function validateBookingFacility(array $data): array
    {
        return $this->bookingFacilityValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення Booking.
     */
    public function validateBooking(array $data): array
    {
        return $this->bookingValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення Dormitory.
     */
    public function validateDormitory(array $data): array
    {
        return $this->dormitoryValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення Facility.
     */
    public function validateFacility(array $data): array
    {
        return $this->facilityValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення MaintenanceRequest.
     */
    public function validateMaintenanceRequest(array $data): array
    {
        return $this->maintenanceRequestValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення Payment.
     */
    public function validatePayment(array $data): array
    {
        return $this->paymentValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення Review.
     */
    public function validateReview(array $data): array
    {
        return $this->reviewValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення Room.
     */
    public function validateRoom(array $data): array
    {
        return $this->roomValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення Staff.
     */
    public function validateStaff(array $data): array
    {
        return $this->staffValidator->validate($data);
    }

    /**
     * Валідація даних для створення/оновлення Student.
     */
    public function validateStudent(array $data): array
    {
        return $this->studentValidator->validate($data);
    }
}