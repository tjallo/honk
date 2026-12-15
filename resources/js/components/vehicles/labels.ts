import { msg } from '@/lib/i18n';
export const vehicleTypeLabels: Record<
    App.Modules.Vehicles.Enums.VehicleType,
    string
> = {
    motorcycle: msg('Motorcycle'),
    car: msg('Car'),
};

export const fuelTypeLabels: Record<
    App.Modules.Vehicles.Enums.FuelType,
    string
> = {
    petrol: msg('Petrol'),
    diesel: msg('Diesel'),
    lpg: msg('LPG'),
    other: msg('Other'),
};
