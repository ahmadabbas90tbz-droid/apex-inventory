<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingController extends Controller
{
    /**
     * Get all settings key-value list.
     */
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');
        return response()->json($settings);
    }

    /**
     * Update settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'nullable|string|max:255',
            'company_logo' => 'nullable|string', // base64 encoded logo image
            'currency' => 'nullable|string|max:10',
            'reorder_level' => 'nullable|integer|min:0',
            'pdf_header' => 'nullable|string',
            'pdf_footer' => 'nullable|string',
            'dark_mode' => 'nullable|string|in:true,false',
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value ?? '');
        }

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully.',
            'settings' => Setting::all()->pluck('value', 'key')
        ]);
    }

    /**
     * Export the local MySQL database as a .sql file.
     */
    public function backup()
    {
        try {
            $tables = DB::select('SHOW TABLES');
            $dbNameKey = 'Tables_in_' . env('DB_DATABASE', 'inventory_db');
            
            $sqlDump = "-- Apex Inventory Management System Backup\n";
            $sqlDump .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
            $sqlDump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $tableObj) {
                $tableName = $tableObj->$dbNameKey;

                // 1. Get CREATE TABLE statement
                $createTableQuery = DB::select("SHOW CREATE TABLE `{$tableName}`")[0];
                $createTableSql = $createTableQuery->{'Create Table'};
                
                $sqlDump .= "DROP TABLE IF EXISTS `{$tableName}`;\n";
                $sqlDump .= $createTableSql . ";\n\n";

                // 2. Get table rows
                $rows = DB::table($tableName)->get();
                if ($rows->count() > 0) {
                    $sqlDump .= "INSERT INTO `{$tableName}` VALUES \n";
                    $insertRows = [];
                    foreach ($rows as $row) {
                        $values = [];
                        foreach ((array)$row as $column => $value) {
                            if (is_null($value)) {
                                $values[] = 'NULL';
                            } else {
                                $escapedValue = addslashes($value);
                                $values[] = "'{$escapedValue}'";
                            }
                        }
                        $insertRows[] = "(" . implode(", ", $values) . ")";
                    }
                    $sqlDump .= implode(",\n", $insertRows) . ";\n\n";
                }
            }

            $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";

            $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';

            return response($sqlDump, 200, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Backup failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Restore the local MySQL database from an uploaded .sql file.
     */
    public function restore(Request $request)
    {
        $request->validate([
            'sql_file' => 'required|file',
        ]);

        try {
            $file = $request->file('sql_file');
            $sqlContent = file_get_contents($file->getRealPath());

            // Disable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            // Split file by semicolons, ignoring comments and formatting
            // A simple query parser
            $queries = explode(";\n", $sqlContent);

            foreach ($queries as $query) {
                $trimmedQuery = trim($query);
                if (!empty($trimmedQuery) && strpos($trimmedQuery, '--') !== 0) {
                    DB::unprepared($trimmedQuery . ';');
                }
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            return response()->json([
                'success' => true,
                'message' => 'Database restored successfully.'
            ]);

        } catch (\Exception $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            return response()->json([
                'success' => false,
                'message' => 'Restore failed: ' . $e->getMessage()
            ], 500);
        }
    }
}
