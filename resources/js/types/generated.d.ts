declare namespace App {
namespace Data {
export type AuthData = {
readonly user: App.Data.UserData | null,
};
export type LegalPageData = {
readonly title: string,
readonly updated: string,
readonly sections: {
heading: string,
body: string[],
}[],
};
export type RegionPageData = {
readonly timezone: string,
readonly currency: string,
readonly timezones: string[],
readonly currencies: string[],
};
export type SharedData = {
readonly name: string,
readonly auth: App.Data.AuthData,
readonly sidebarOpen: boolean,
readonly uploadsEnabled: boolean,
readonly unreadNotifications: number,
readonly locale: string,
readonly version: string,
readonly repositoryUrl: string,
};
export type StorageKindData = {
readonly kind: App.Modules.Vehicles.Enums.AttachmentKind,
readonly count: number,
readonly bytes: number,
};
export type StoragePageData = {
readonly used_bytes: number,
readonly quota_bytes: number,
readonly kinds: App.Data.StorageKindData[],
readonly largest: App.Modules.Vehicles.Data.AttachmentData[],
};
export type UserData = {
readonly id: number,
readonly name: string,
readonly email: string,
readonly email_verified_at: string | null,
readonly is_admin: boolean,
readonly currency: string,
readonly timezone: string,
};
namespace Admin {
export type AdminActivityPageData = {
readonly logs: App.Data.Admin.AuditLogData[],
readonly page: number,
readonly last_page: number,
readonly action: string,
readonly actions: string[],
};
export type AdminDashboardData = {
readonly users: number,
readonly verified: number,
readonly new_7_days: number,
readonly new_30_days: number,
readonly active_7_days: number,
readonly active_30_days: number,
readonly suspended: number,
readonly vehicles: number,
readonly attachments: number,
readonly storage_bytes: number,
readonly queued_jobs: number,
readonly failed_jobs: number,
readonly stale_uploads: number,
readonly registration_open: boolean,
readonly two_factor_required: boolean,
};
export type AdminUserData = {
readonly id: number,
readonly name: string,
readonly email: string,
readonly role: string,
readonly verified: boolean,
readonly invited: boolean,
readonly two_factor: boolean,
readonly suspended_at: string | null,
readonly suspension_reason: string | null,
readonly vehicles_count: number,
readonly storage_used_bytes: number,
readonly storage_quota_bytes: number,
readonly has_quota_override: boolean,
readonly last_active_at: string | null,
readonly created_at: string,
};
export type AdminUserPageData = {
readonly user: App.Data.Admin.AdminUserData,
readonly locale: string,
readonly expenses_count: number,
readonly documents_count: number,
readonly attachments_count: number,
readonly terms_accepted_at: string | null,
readonly kinds: App.Data.StorageKindData[],
readonly activity: App.Data.Admin.AuditLogData[],
readonly is_self: boolean,
};
export type AdminUsersPageData = {
readonly users: App.Data.Admin.AdminUserData[],
readonly page: number,
readonly last_page: number,
readonly total: number,
readonly search: string,
readonly filter: string,
readonly sort: string,
};
export type AuditLogData = {
readonly id: number,
readonly action: string,
readonly label: string,
readonly actor: string | null,
readonly subject: string | null,
readonly detail: string | null,
readonly created_at: string,
};
}
}
namespace Enums {
export type AuditAction = 'user.invited' | 'user.invitation_revoked' | 'user.suspended' | 'user.unsuspended' | 'user.deleted' | 'user.promoted' | 'user.demoted' | 'user.quota_changed' | 'user.verification_resent';
export type UserRole = 'user' | 'admin';
}
namespace Modules {
namespace Documents {
namespace Data {
export type DocumentData = {
readonly id: number,
readonly title: string,
readonly vehicle_id: number | null,
readonly vehicle_name: string | null,
readonly expires_on: string | null,
readonly notes: string | null,
readonly status: App.Modules.Documents.Enums.DocumentStatus,
readonly days_left: number | null,
readonly attachments: App.Modules.Vehicles.Data.AttachmentData[],
readonly reminders: App.Modules.Reminders.Data.ReminderData[],
};
export type DocumentsPageData = {
readonly documents: App.Modules.Documents.Data.DocumentData[],
readonly vehicles: App.Modules.Vehicles.Data.VehicleOptionData[],
};
}
namespace Enums {
export type DocumentStatus = 'expired' | 'expiring' | 'ok' | 'none';
}
}
namespace Ledger {
namespace Data {
export type CategoriesPageData = {
readonly categories: App.Modules.Ledger.Data.CategoryData[],
};
export type CategoryData = {
readonly id: number,
readonly name: string,
readonly is_system: boolean,
readonly is_fixed: boolean,
};
export type ExpenseData = {
readonly id: number,
readonly date: string,
readonly category_id: number,
readonly category_name: string,
readonly vehicle_id: number | null,
readonly vehicle_name: string | null,
readonly amount_cents: number,
readonly description: string | null,
readonly covers_from: string | null,
readonly covers_to: string | null,
readonly source: string | null,
readonly is_auto: boolean,
readonly attachments: App.Modules.Vehicles.Data.AttachmentData[],
};
export type ExpensesPageData = {
readonly expenses: App.Modules.Ledger.Data.ExpenseData[],
readonly categories: App.Modules.Ledger.Data.CategoryData[],
readonly vehicles: App.Modules.Vehicles.Data.VehicleOptionData[],
readonly years: number[],
readonly category_id: number | null,
readonly year: number | null,
readonly vehicle_id: number | null,
};
export type RecurringExpenseData = {
readonly id: number,
readonly description: string,
readonly category_id: number,
readonly category_name: string,
readonly vehicle_id: number | null,
readonly vehicle_name: string | null,
readonly amount_cents: number,
readonly interval: App.Modules.Ledger.Enums.Interval,
readonly paid: App.Modules.Ledger.Enums.PaidTiming,
readonly start_date: string,
readonly end_date: string | null,
readonly next_date: string | null,
readonly has_entries: boolean,
readonly attachments: App.Modules.Vehicles.Data.AttachmentData[],
readonly reminders: App.Modules.Reminders.Data.ReminderData[],
};
export type RecurringPageData = {
readonly recurring_expenses: App.Modules.Ledger.Data.RecurringExpenseData[],
readonly categories: App.Modules.Ledger.Data.CategoryData[],
readonly vehicles: App.Modules.Vehicles.Data.VehicleOptionData[],
};
}
namespace Enums {
export type Interval = 'monthly' | 'bimonthly' | 'quarterly' | 'half_yearly' | 'yearly';
export type PaidTiming = 'in_advance' | 'afterwards';
}
}
namespace Reminders {
namespace Data {
export type NotificationData = {
readonly id: string,
readonly title: string,
readonly message: string,
readonly url: string,
readonly vehicle_name: string | null,
readonly created_at: string,
readonly read: boolean,
};
export type NotificationSettingsData = {
readonly notify_mail: boolean,
readonly email: string,
};
export type NotificationsPageData = {
readonly notifications: App.Modules.Reminders.Data.NotificationData[],
};
export type ReminderData = {
readonly amount: number,
readonly unit: App.Modules.Reminders.Enums.ReminderUnit,
};
}
namespace Enums {
export type ReminderUnit = 'days' | 'weeks' | 'months';
}
}
namespace Vehicles {
namespace Data {
export type AttachmentData = {
readonly id: number,
readonly name: string,
readonly kind: App.Modules.Vehicles.Enums.AttachmentKind,
readonly mime_type: string,
readonly size_bytes: number,
readonly added_on: string,
readonly has_thumbnail: boolean,
readonly is_primary: boolean,
};
export type CategoryCostData = {
readonly category: string,
readonly amount_cents: number,
};
export type ConsumptionData = {
readonly litres_per_100km: number,
readonly km_per_litre: number,
};
export type ConsumptionPointData = {
readonly date: string,
readonly litres_per_100km: number,
readonly average_3m: number | null,
};
export type DraftFillUpData = {
readonly id: number,
readonly vehicle_id: number,
readonly vehicle_name: string,
readonly date: string,
readonly photo_count: number,
};
export type DueItemData = {
readonly kind: string,
readonly title: string,
readonly status: string,
readonly detail: string,
readonly vehicle_id: number | null,
readonly vehicle_name: string | null,
readonly url: string,
readonly urgency: number,
};
export type FillUpPageData = {
readonly vehicles: App.Modules.Vehicles.Data.VehicleData[],
readonly vehicle_id: number | null,
readonly fuel_grades: App.Modules.Vehicles.Data.FuelGradeData[],
readonly stations: string[],
};
export type FuelEntryData = {
readonly id: number,
readonly date: string,
readonly odometer_km: number | null,
readonly litres: number | null,
readonly amount_cents: number | null,
readonly is_full: boolean,
readonly is_draft: boolean,
readonly missed_previous: boolean,
readonly fuel_grade_id: number | null,
readonly fuel_grade_name: string | null,
readonly station: string | null,
readonly notes: string | null,
readonly consumption: App.Modules.Vehicles.Data.ConsumptionData | null,
readonly attachments: App.Modules.Vehicles.Data.AttachmentData[],
};
export type FuelGradeData = {
readonly id: number,
readonly name: string,
readonly fuel_type: App.Modules.Vehicles.Enums.FuelType | null,
readonly in_use: boolean,
};
export type FuelGradesPageData = {
readonly grades: App.Modules.Vehicles.Data.FuelGradeData[],
};
export type FuelImportErrorData = {
readonly line: number,
readonly field: string,
};
export type FuelImportPageData = {
readonly vehicle_id: number,
readonly vehicle_name: string,
readonly preview: App.Modules.Vehicles.Data.FuelImportPreviewData | null,
};
export type FuelImportPreviewData = {
readonly headers: string[],
readonly mapping: Record<string, number | null>,
readonly date_format: string,
readonly ready: number,
readonly duplicates: number,
readonly invalid: number,
readonly sample: App.Modules.Vehicles.Data.FuelImportRowData[],
readonly errors: App.Modules.Vehicles.Data.FuelImportErrorData[],
};
export type FuelImportRowData = {
readonly date: string,
readonly odometer_km: number,
readonly litres: string,
readonly amount_cents: number,
readonly is_full: boolean,
readonly station: string | null,
};
export type HomePageData = {
readonly vehicles: App.Modules.Vehicles.Data.VehicleSummaryData[],
readonly drafts: App.Modules.Vehicles.Data.DraftFillUpData[],
readonly due: App.Modules.Vehicles.Data.DueItemData[],
};
export type MaintenanceRecordData = {
readonly id: number,
readonly date: string | null,
readonly odometer_km: number,
readonly title: string,
readonly amount_cents: number | null,
readonly by_previous_owner: boolean,
readonly service_interval_ids: number[],
readonly service_interval_names: string[],
readonly notes: string | null,
readonly attachments: App.Modules.Vehicles.Data.AttachmentData[],
};
export type MonthCostData = {
readonly month: string,
readonly categories: App.Modules.Vehicles.Data.CategoryCostData[],
readonly paid_cents: number,
};
export type OdometerReadingData = {
readonly id: number,
readonly date: string,
readonly odometer_km: number,
readonly source_type: string | null,
readonly notes: string | null,
readonly attachments: App.Modules.Vehicles.Data.AttachmentData[],
};
export type PricePointData = {
readonly date: string,
readonly price_per_litre_cents: number,
};
export type ServiceIntervalData = {
readonly id: number,
readonly name: string,
readonly every_km: number | null,
readonly every_months: number | null,
readonly notes: string | null,
readonly last_done_date: string | null,
readonly last_done_km: number | null,
readonly last_done_by_previous_owner: boolean,
readonly status: App.Modules.Vehicles.Enums.ServiceStatus,
readonly next_due_km: number | null,
readonly next_due_date: string | null,
readonly remaining_km: number | null,
readonly remaining_days: number | null,
readonly estimate_from: string | null,
readonly estimate_to: string | null,
readonly limit: App.Modules.Vehicles.Enums.ServiceLimit | null,
readonly days_until_due: number | null,
};
export type UpcomingExpenseData = {
readonly id: number,
readonly description: string,
readonly date: string,
readonly amount_cents: number,
};
export type VehicleData = {
readonly id: number,
readonly name: string,
readonly type: App.Modules.Vehicles.Enums.VehicleType,
readonly fuel_type: App.Modules.Vehicles.Enums.FuelType,
readonly license_plate: string | null,
readonly starting_odometer_km: number,
readonly current_odometer_km: number,
readonly is_archived: boolean,
readonly make: string | null,
readonly model: string | null,
readonly year: number | null,
readonly tank_litres: number | null,
readonly purchase_date: string | null,
readonly purchase_price_cents: number | null,
readonly estimated_value_cents: number | null,
readonly sold_date: string | null,
readonly sale_price_cents: number | null,
readonly sale_odometer_km: number | null,
readonly cover_id: number | null,
readonly last_fuel_grade_id: number | null,
};
export type VehicleOptionData = {
readonly id: number,
readonly name: string,
readonly is_archived: boolean,
};
export type VehicleShowData = {
readonly vehicle: App.Modules.Vehicles.Data.VehicleData,
readonly fuel_entries: App.Modules.Vehicles.Data.FuelEntryData[],
readonly average_consumption: App.Modules.Vehicles.Data.ConsumptionData | null,
readonly maintenance_records: App.Modules.Vehicles.Data.MaintenanceRecordData[],
readonly recurring_expenses: App.Modules.Ledger.Data.RecurringExpenseData[],
readonly readings: App.Modules.Vehicles.Data.OdometerReadingData[],
readonly expenses: App.Modules.Ledger.Data.ExpenseData[],
readonly categories: App.Modules.Ledger.Data.CategoryData[],
readonly stats: App.Modules.Vehicles.Data.VehicleStatsData,
readonly attachments: App.Modules.Vehicles.Data.AttachmentData[],
readonly fuel_grades: App.Modules.Vehicles.Data.FuelGradeData[],
readonly stations: string[],
readonly service_intervals: App.Modules.Vehicles.Data.ServiceIntervalData[],
};
export type VehicleStatsData = {
readonly distance_km: number,
readonly days_owned: number | null,
readonly km_per_month: number | null,
readonly km_per_year: number | null,
readonly total_spend_cents: number,
readonly cost_to_date_cents: number,
readonly cost_per_km_cents: number | null,
readonly fuel_cost_per_km_cents: number | null,
readonly running_cost_per_km_cents: number | null,
readonly cost_per_month_cents: number | null,
readonly costs_by_category: App.Modules.Vehicles.Data.CategoryCostData[],
readonly ownership_cost_cents: number | null,
readonly ownership_cost_per_km_cents: number | null,
readonly ownership_cost_per_month_cents: number | null,
readonly total_litres: number,
readonly fill_up_count: number,
readonly consumption: App.Modules.Vehicles.Data.ConsumptionData | null,
readonly best_litres_per_100km: number | null,
readonly worst_litres_per_100km: number | null,
readonly average_km_between_fill_ups: number | null,
readonly price_per_litre_cents: number | null,
readonly cheapest_price_per_litre_cents: number | null,
readonly dearest_price_per_litre_cents: number | null,
readonly range_km: number | null,
readonly years: App.Modules.Vehicles.Data.YearStatsData[],
readonly monthly_costs: App.Modules.Vehicles.Data.MonthCostData[],
readonly consumption_series: App.Modules.Vehicles.Data.ConsumptionPointData[],
readonly price_series: App.Modules.Vehicles.Data.PricePointData[],
};
export type VehicleSummaryData = {
readonly vehicle: App.Modules.Vehicles.Data.VehicleData,
readonly last_consumption: App.Modules.Vehicles.Data.ConsumptionData | null,
readonly average_consumption: App.Modules.Vehicles.Data.ConsumptionData | null,
readonly cost_this_year_cents: number,
readonly paid_this_year_cents: number,
readonly costs_by_category: App.Modules.Vehicles.Data.CategoryCostData[],
readonly upcoming: App.Modules.Vehicles.Data.UpcomingExpenseData[],
readonly due: App.Modules.Vehicles.Data.DueItemData[],
readonly cost_per_km_cents: number | null,
readonly range_km: number | null,
};
export type VehiclesPageData = {
readonly vehicles: App.Modules.Vehicles.Data.VehicleSummaryData[],
readonly archived: boolean,
};
export type YearStatsData = {
readonly year: number,
readonly km: number | null,
readonly litres: number,
readonly litres_per_100km: number | null,
readonly spend_cents: number,
readonly cost_cents: number,
readonly cost_per_km_cents: number | null,
};
}
namespace Enums {
export type AttachmentKind = 'image' | 'video' | 'audio' | 'pdf';
export type AttachmentStatus = 'pending' | 'ready' | 'failed';
export type FuelType = 'petrol' | 'diesel' | 'lpg' | 'other';
export type ServiceLimit = 'distance' | 'time';
export type ServiceStatus = 'ok' | 'due_soon' | 'overdue' | 'never';
export type VehicleType = 'motorcycle' | 'car';
}
}
}
namespace Support {
export type Locale = 'en' | 'nl';
}
}
