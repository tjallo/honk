/** A file of a vehicle together with the record it hangs on. */
export type VehicleFile = {
    attachment: App.Modules.Vehicles.Data.AttachmentData;
    label: string;
    /** The vehicle page tab that shows the record. */
    tab: string;
    /** Matches the record's data-record attribute. */
    record: string;
    date: string;
};

type WithFiles = {
    id: number;
    attachments: App.Modules.Vehicles.Data.AttachmentData[];
};

export function filesOf<T extends WithFiles>(
    records: T[],
    type: string,
    tab: string,
    label: string,
    date: (record: T) => string,
): VehicleFile[] {
    return records.flatMap((record) =>
        record.attachments.map((attachment) => ({
            attachment,
            label,
            tab,
            record: `${type}-${record.id}`,
            date: date(record),
        })),
    );
}
