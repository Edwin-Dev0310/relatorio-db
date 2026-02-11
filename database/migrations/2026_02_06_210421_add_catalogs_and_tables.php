<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Asegurar que los esquemas de destino existan en Postgres
        DB::statement('CREATE SCHEMA IF NOT EXISTS record');

        // --- SECCIÓN: CATÁLOGOS BASE ---
        Schema::create('catalog.control_centers', function (Blueprint $table) {
            $table->id(); // BigInteger por defecto
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Tabla que almacena los centros de control por sede');
        });

        Schema::create('catalog.customer_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name'); // registros: centro de carga, y generador
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de tipos de clientes (ej. centro de carga, generador) por sede');
        });

        Schema::create('catalog.customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->foreignId('control_center_id')->constrained('catalog.control_centers');
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Tabla que almacena los clientes asociados a un centro de control y sede');
        });

        Schema::create('catalog.customer_users_responsible', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('auth.users');
            $table->foreignId('customer_id')->constrained('catalog.customers');
            $table->foreignId('sede_id')->constrained('core.sedes');
            // Restricción de unicidad para la combinación solicitada
            $table->unique(['user_id', 'customer_id', 'sede_id'], 'unique_user_customer_sede');
            $table->comment('Tabla pivote que relaciona usuarios responsables con clientes por sede');
        });

        Schema::create('catalog.customer_substations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->foreignId('customer_id')->constrained('catalog.customers');
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Tabla que almacena las subestaciones asociadas a un cliente por sede');
        });

        Schema::create('catalog.station_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->foreignId('station_id')->constrained('catalog.customer_substations');
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Tabla que almacena los equipos instalados en cada subestación');
        });

        // --- SECCIÓN: CONFIGURACIÓN DE TRABAJO ---

        Schema::create('catalog.work_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name'); // Vivo, Muerto
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de tipos de trabajo (ej. trabajo en vivo o en muerto) por sede');
        });

        Schema::create('catalog.shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name');
            $table->time('time_from');
            $table->time('time_to');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de turnos operativos por sede con horario definido');
        });

        Schema::create('catalog.work_request_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name');
            $table->integer('days_from')->nullable();
            $table->text('days_to')->nullable(); // Ej: "5-en adelante"
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de tipos de solicitud de trabajo según rango de días');
        });

        Schema::create('catalog.activities_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de tipos de actividades operativas por sede');
        });

        Schema::create('catalog.work_request_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name');
            $table->text('color')->nullable();
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de estatus de las solicitudes de trabajo con color identificador');
        });

        Schema::create('catalog.license_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name');
            $table->text('color')->nullable();
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de estatus de las licencias operativas con color identificador');
        });

        Schema::create('catalog.control_management', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('core.sedes');
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de áreas o tipos de control de gestión por sede');
        });

        // --- SECCIÓN: REGISTROS DE SOLICITUDES Y LICENCIAS ---

        Schema::create('record.work_requests', function (Blueprint $table) {
            $table->id();
            $table->integer('folio_no');
            $table->text('folio');
            $table->foreignId('user_receipt_id')->constrained('auth.users');
            $table->dateTime('date_receipt');
            $table->dateTime('date_start');
            $table->dateTime('date_end');
            $table->foreignId('customer_type_id')->constrained('catalog.customer_types');
            $table->foreignId('user_responsible_id')->constrained('auth.users');
            $table->foreignId('customer_id')->constrained('catalog.customers');
            $table->foreignId('customer_substation_id')->constrained('catalog.customer_substations');
            $table->foreignId('station_equipment_id')->constrained('catalog.station_equipments');
            $table->text('auxiliary_equipment')->nullable();
            $table->foreignId('work_type_id')->constrained('catalog.work_types');
            $table->foreignId('shift_id')->constrained('catalog.shifts');
            $table->foreignId('work_request_type_id')->constrained('catalog.work_request_types');
            $table->foreignId('work_request_status_id')->constrained('catalog.work_request_statuses');
            $table->text('work_done')->nullable();
            $table->text('work_observations')->nullable();
            $table->text('observations_control_center')->nullable();
            
            // Auditoría y Estados de Flujo
            $table->dateTime('cancel_at')->nullable();
            $table->foreignId('cancel_by')->nullable()->constrained('auth.users');
            $table->text('cancel_reason')->nullable();
            $table->dateTime('authorized_at')->nullable();
            $table->foreignId('authorized_by')->nullable()->constrained('auth.users');
            $table->dateTime('rescheduled_at')->nullable();
            $table->foreignId('rescheduled_by')->nullable()->constrained('auth.users');
            $table->text('rescheduled_reason')->nullable();
            $table->comment('Tabla principal que almacena las solicitudes de trabajo registradas en el sistema');
        });
            
        Schema::create('record.work_request_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_request_id')->constrained('record.work_requests');
            $table->integer('folio_no');
            $table->text('folio');
            $table->foreignId('user_receipt_id')->constrained('auth.users');
            $table->dateTime('date_receipt');
            $table->dateTime('date_start');
            $table->dateTime('date_end');
            $table->foreignId('customer_type_id')->constrained('catalog.customer_types');
            $table->foreignId('user_responsible_id')->constrained('auth.users');
            $table->foreignId('customer_id')->constrained('catalog.customers');
            $table->foreignId('customer_substation_id')->constrained('catalog.customer_substations');
            $table->foreignId('station_equipment_id')->constrained('catalog.station_equipments');
            $table->text('auxiliary_equipment')->nullable();
            $table->foreignId('work_type_id')->constrained('catalog.work_types');
            $table->foreignId('shift_id')->constrained('catalog.shifts');
            $table->foreignId('work_request_type_id')->constrained('catalog.work_request_types');
            $table->foreignId('work_request_status_id')->constrained('catalog.work_request_statuses');
            $table->text('work_done')->nullable();
            $table->text('work_observations')->nullable();
            $table->text('observations_control_center')->nullable();
            
            // Específicos de Licencia
            $table->foreignId('license_status_id')->constrained('catalog.license_statuses');
            $table->dateTime('opening_at')->nullable();
            $table->foreignId('opening_by')->nullable()->constrained('auth.users');
            $table->dateTime('closing_at')->nullable();
            $table->foreignId('closing_by')->nullable()->constrained('auth.users');
            $table->comment('Tabla que almacena las licencias generadas a partir de una solicitud de trabajo');
        });

        // --- SECCIÓN: EVENTOS Y ACTIVIDADES ---

        Schema::create('catalog.event_types', function (Blueprint $table) {
            $table->id();
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de tipos de eventos que pueden ocurrir durante una licencia');
        });

        Schema::create('record.work_request_licenses_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_type_id')->constrained('catalog.event_types');
            $table->foreignId('work_request_license_id')->constrained('record.work_request_licenses');
            $table->foreignId('customer_substation_id')->constrained('catalog.customer_substations');
            $table->text('description');
            $table->dateTime('created_at')->useCurrent();
            $table->foreignId('created_by')->constrained('auth.users');
            $table->comment('Tabla que registra los eventos ocurridos durante la ejecución de una licencia');
        });

        Schema::create('record.report_activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_request_id')->constrained('record.work_requests');
            $table->json('work_request_json');
            $table->foreignId('work_request_license_id')->constrained('record.work_request_licenses');
            $table->json('work_request_license_json');
            $table->foreignId('customer_id')->constrained('catalog.customers');
            $table->foreignId('customer_substation_id')->constrained('catalog.customer_substations');
            $table->foreignId('control_management_id')->constrained('catalog.control_management');
            $table->foreignId('shift_id')->constrained('catalog.shifts');
            $table->foreignId('activity_id')->constrained('catalog.activities_types');
            $table->dateTime('created_at')->useCurrent();
            $table->foreignId('created_by')->constrained('auth.users');
            $table->text('closing_at')->nullable();
            $table->text('observations')->nullable();
            $table->comment('Tabla que almacena el reporte de actividades realizadas asociadas a solicitudes y licencias');
        });

        // --- SECCIÓN: MANIOBRAS ---

        Schema::create('catalog.equipment_types', function (Blueprint $table) {
            $table->id();
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de tipos de equipos utilizados en maniobras');
        });

        Schema::create('catalog.maneuver_staffs', function (Blueprint $table) {
            $table->id();
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de personal o roles que participan en maniobras');
        });

        Schema::create('catalog.maneuver_detail_types', function (Blueprint $table) {
            $table->id();
            $table->text('name');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Catálogo de tipos de detalle que componen una maniobra');
        });

        Schema::create('catalog.maneuvers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_substation_id')->constrained('catalog.customer_substations');
            $table->foreignId('equipment_type_id')->constrained('catalog.equipment_types');
            $table->text('code');
            $table->text('description');
            $table->text('file')->nullable();
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Tabla que almacena las maniobras configuradas por subestación y tipo de equipo');
        });

        Schema::create('catalog.maneuver_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maneuver_id')->constrained('catalog.maneuvers');
            $table->foreignId('maneuver_detail_type_id')->constrained('catalog.maneuver_detail_types');
            $table->foreignId('customer_substation_id')->constrained('catalog.customer_substations');
            $table->foreignId('maneuver_staff_id')->constrained('catalog.maneuver_staffs');
            $table->foreignId('equipment_type_id')->constrained('catalog.equipment_types');
            $table->text('code');
            $table->text('description');
            $table->foreignId('status_id')->constrained('catalog.statuses');
            $table->comment('Tabla que define el detalle específico de cada maniobra');
        });

        Schema::create('record.work_request_license_maneuvers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_request_id')->constrained('record.work_requests');
            $table->foreignId('work_request_license_id')->constrained('record.work_request_licenses');
            $table->foreignId('maneuver_id')->constrained('catalog.maneuvers');
            $table->foreignId('maneuver_detail_id')->constrained('catalog.maneuver_details');
            $table->text('description')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->foreignId('created_by')->constrained('auth.users');
            $table->comment('Tabla que relaciona maniobras ejecutadas dentro de una licencia de trabajo');
        });
    }

    public function down(): void
    {
        // Se eliminan en orden inverso para evitar conflictos de FK
        Schema::dropIfExists('record.work_request_license_maneuvers');
        Schema::dropIfExists('catalog.maneuver_details');
        Schema::dropIfExists('catalog.maneuvers');
        Schema::dropIfExists('catalog.maneuver_detail_types');
        Schema::dropIfExists('catalog.maneuver_staffs');
        Schema::dropIfExists('catalog.equipment_types');
        Schema::dropIfExists('record.report_activity');
        Schema::dropIfExists('record.work_request_licenses_events');
        Schema::dropIfExists('catalog.event_types');
        Schema::dropIfExists('record.work_request_licenses');
        Schema::dropIfExists('record.work_requests');
        Schema::dropIfExists('catalog.control_management');
        Schema::dropIfExists('catalog.license_statuses');
        Schema::dropIfExists('catalog.work_request_statuses');
        Schema::dropIfExists('catalog.activities_types');
        Schema::dropIfExists('catalog.work_request_types');
        Schema::dropIfExists('catalog.shifts');
        Schema::dropIfExists('catalog.work_types');
        Schema::dropIfExists('catalog.station_equipments');
        Schema::dropIfExists('catalog.customer_substations');
        Schema::dropIfExists('catalog.customer_users_responsible');
        Schema::dropIfExists('catalog.customers');
        Schema::dropIfExists('catalog.customer_types');
        Schema::dropIfExists('catalog.control_centers');
    }
};
