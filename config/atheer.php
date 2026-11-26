<?php

/*
| ATHEER's data, as the desktop app defines it (ATHEER/lib/local/schema.ts).
| The web editors send the same small queries they always did; the server
| accepts only these tables and columns, and every row belongs to the
| project in the URL.
|
| Column types: pk, text, int, real, bool, json, ts, created, updated.
| majarra_projects is the project itself (atheer_projects); the rest are
| stored as records of the project.
*/

return [

    // Storage per project owner. An admin can raise it for one person.
    'quota_bytes' => 50 * 1024 * 1024,

    // Largest single save (one request).
    'max_request_bytes' => 8 * 1024 * 1024,

    /*
    | When the owner's access ends, their projects are deleted after a week:
    | a warning on day 0, a final warning on day 5, deletion on day 7.
    */
    'retention_warning_days' => 5,
    'retention_delete_days' => 7,

    /*
    | Two people editing one project: the last save wins, but the person who
    | saved within this many minutes is told their change was replaced. The
    | notice is sent at most once per person per project in the second window.
    */
    'conflict_minutes' => 15,
    'conflict_notice_minutes' => 30,

    'tables' => [
        'majarra_screenplay' => ['id' => 'pk', 'project_id' => 'text', 'blocks' => 'json', 'locked' => 'bool', 'locked_at' => 'ts', 'updated_at' => 'updated'],
        'majarra_screenplay_notes' => ['id' => 'pk', 'project_id' => 'text', 'quote' => 'text', 'body' => 'text', 'block_id' => 'text', 'start_offset' => 'int', 'end_offset' => 'int', 'created_at' => 'created'],
        'majarra_elements' => ['id' => 'pk', 'project_id' => 'text', 'category' => 'text', 'name' => 'text', 'cast_member_id' => 'text', 'image_url' => 'text', 'description' => 'text', 'casting_status' => 'text', 'gallery' => 'json', 'custom_label' => 'text', 'created_at' => 'created'],
        'majarra_element_tags' => ['id' => 'pk', 'project_id' => 'text', 'element_id' => 'text', 'block_id' => 'text', 'scene_id' => 'text', 'quote' => 'text', 'start_offset' => 'int', 'end_offset' => 'int', 'created_at' => 'created'],
        'majarra_crew' => ['id' => 'pk', 'project_id' => 'text', 'name' => 'text', 'name_ar' => 'text', 'role' => 'text', 'department' => 'text', 'email' => 'text', 'phone' => 'text', 'status' => 'text', 'emergency_contact' => 'text', 'notes' => 'text', 'created_at' => 'created'],
        'majarra_shoot_days' => ['id' => 'pk', 'project_id' => 'text', 'day_number' => 'int', 'shoot_date' => 'text', 'location' => 'text', 'location_address' => 'text', 'parking' => 'text', 'general_call' => 'text', 'estimated_hours' => 'real', 'notes' => 'text', 'created_at' => 'created'],
        'majarra_strips' => ['id' => 'pk', 'project_id' => 'text', 'shoot_day_id' => 'text', 'scene_id' => 'text', 'sort_order' => 'int', 'created_at' => 'created'],
        'majarra_script_versions' => ['id' => 'pk', 'project_id' => 'text', 'label' => 'text', 'blocks' => 'json', 'is_lock' => 'bool', 'color' => 'text', 'created_at' => 'created'],
        'majarra_budget' => ['id' => 'pk', 'project_id' => 'text', 'name' => 'text', 'department' => 'text', 'above_below' => 'text', 'estimated' => 'real', 'actual' => 'real', 'created_at' => 'created'],
        'majarra_shots' => ['id' => 'pk', 'project_id' => 'text', 'scene_id' => 'text', 'shot_number' => 'text', 'description' => 'text', 'shot_type' => 'text', 'lens' => 'text', 'movement' => 'text', 'angle' => 'text', 'status' => 'text', 'characters' => 'json', 'notes' => 'text', 'created_at' => 'created'],
        'majarra_call_sheets' => ['id' => 'pk', 'project_id' => 'text', 'schedule_day_id' => 'text', 'title' => 'text', 'general_call' => 'text', 'location' => 'text', 'weather' => 'text', 'notes' => 'text', 'published' => 'bool', 'created_at' => 'created'],
        'majarra_scratchpad' => ['id' => 'pk', 'project_id' => 'text', 'content' => 'text', 'sketch' => 'text', 'updated_at' => 'updated'],
        'majarra_floorplans' => ['id' => 'pk', 'project_id' => 'text', 'scene_id' => 'text', 'items' => 'json', 'updated_at' => 'updated'],
        'majarra_storyboard_frames' => ['id' => 'pk', 'project_id' => 'text', 'scene_id' => 'text', 'shot_id' => 'text', 'image' => 'text', 'scene_3d' => 'json', 'caption' => 'text', 'lens' => 'text', 'sort_order' => 'int', 'created_at' => 'created', 'updated_at' => 'updated'],
        'majarra_scenes' => ['id' => 'pk', 'project_id' => 'text', 'scene_number' => 'text', 'heading' => 'text', 'synopsis' => 'text', 'location' => 'text', 'int_ext' => 'text', 'day_night' => 'text', 'page_count' => 'real', 'status' => 'text', 'cast_ids' => 'json', 'notes' => 'text', 'sort_order' => 'int', 'created_at' => 'created'],
    ],

    // The project row itself: what the editors may read and change.
    'project_columns' => ['id', 'owner_id', 'title', 'logline', 'genre', 'status', 'shoot_days', 'shoot_start', 'shoot_end', 'title_page', 'created_at', 'updated_at'],
    'project_editable' => ['title', 'logline', 'genre', 'status', 'shoot_days', 'shoot_start', 'shoot_end', 'title_page'],

    // PostgREST-style embedded selects the editors use: table(cols).
    'embeds' => [
        'majarra_element_tags' => ['majarra_elements' => ['kind' => 'one', 'fk' => 'element_id', 'ref' => 'id']],
    ],

];
