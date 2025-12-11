<?php

namespace App\Form;

use App\Entity\Booking;
use App\Entity\BookingFacility;
use App\Entity\Facility;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookingFacilityType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantity')
            ->add('priceAtBooking')
            ->add('booking', EntityType::class, [
                'class' => Booking::class,
                'choice_label' => 'id',
            ])
            ->add('facility', EntityType::class, [
                'class' => Facility::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BookingFacility::class,
        ]);
    }
}
