export type Json =
  | string
  | number
  | boolean
  | null
  | { [key: string]: Json | undefined }
  | Json[]

export type Database = {
  // Allows to automatically instantiate createClient with right options
  // instead of createClient<Database, { PostgrestVersion: 'XX' }>(URL, KEY)
  __InternalSupabase: {
    PostgrestVersion: "14.5"
  }
  public: {
    Tables: {
      announcement_dismissals: {
        Row: {
          announcement_id: string
          user_id: string
        }
        Insert: {
          announcement_id: string
          user_id: string
        }
        Update: {
          announcement_id?: string
          user_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "announcement_dismissals_announcement_id_fkey"
            columns: ["announcement_id"]
            isOneToOne: false
            referencedRelation: "announcements"
            referencedColumns: ["id"]
          },
        ]
      }
      announcements: {
        Row: {
          author_id: string | null
          content: string
          course_id: string | null
          created_at: string | null
          expires_at: string | null
          id: string
          priority: string
          title: string
        }
        Insert: {
          author_id?: string | null
          content: string
          course_id?: string | null
          created_at?: string | null
          expires_at?: string | null
          id?: string
          priority?: string
          title: string
        }
        Update: {
          author_id?: string | null
          content?: string
          course_id?: string | null
          created_at?: string | null
          expires_at?: string | null
          id?: string
          priority?: string
          title?: string
        }
        Relationships: [
          {
            foreignKeyName: "announcements_author_id_fkey"
            columns: ["author_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "announcements_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
        ]
      }
      assignments: {
        Row: {
          course_id: string
          created_at: string
          description: string | null
          due_date: string | null
          id: string
          rubric: string | null
          rubric_data: Json | null
          rubric_file_url: string | null
          rubric_id: string | null
          title: string
        }
        Insert: {
          course_id: string
          created_at?: string
          description?: string | null
          due_date?: string | null
          id?: string
          rubric?: string | null
          rubric_data?: Json | null
          rubric_file_url?: string | null
          rubric_id?: string | null
          title: string
        }
        Update: {
          course_id?: string
          created_at?: string
          description?: string | null
          due_date?: string | null
          id?: string
          rubric?: string | null
          rubric_data?: Json | null
          rubric_file_url?: string | null
          rubric_id?: string | null
          title?: string
        }
        Relationships: [
          {
            foreignKeyName: "assignments_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "assignments_rubric_id_fkey"
            columns: ["rubric_id"]
            isOneToOne: false
            referencedRelation: "rubrics"
            referencedColumns: ["id"]
          },
        ]
      }
      course_files: {
        Row: {
          course_id: string
          created_at: string
          folder: string
          id: string
          mime_type: string | null
          name: string
          size: number
          storage_path: string
          uploaded_by: string | null
        }
        Insert: {
          course_id: string
          created_at?: string
          folder?: string
          id?: string
          mime_type?: string | null
          name: string
          size?: number
          storage_path: string
          uploaded_by?: string | null
        }
        Update: {
          course_id?: string
          created_at?: string
          folder?: string
          id?: string
          mime_type?: string | null
          name?: string
          size?: number
          storage_path?: string
          uploaded_by?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "course_files_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "course_files_uploaded_by_fkey"
            columns: ["uploaded_by"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      course_instructors: {
        Row: {
          added_at: string
          added_by: string | null
          course_id: string
          id: string
          instructor_id: string
        }
        Insert: {
          added_at?: string
          added_by?: string | null
          course_id: string
          id?: string
          instructor_id: string
        }
        Update: {
          added_at?: string
          added_by?: string | null
          course_id?: string
          id?: string
          instructor_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "course_instructors_added_by_fkey"
            columns: ["added_by"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "course_instructors_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "course_instructors_instructor_id_fkey"
            columns: ["instructor_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      course_programs: {
        Row: {
          course_id: string
          program_id: string
        }
        Insert: {
          course_id: string
          program_id: string
        }
        Update: {
          course_id?: string
          program_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "course_programs_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "course_programs_program_id_fkey"
            columns: ["program_id"]
            isOneToOne: false
            referencedRelation: "programs"
            referencedColumns: ["id"]
          },
        ]
      }
      courses: {
        Row: {
          course_type: string | null
          cover_image_url: string | null
          created_at: string
          description: string | null
          id: string
          instructor_id: string | null
          program: string | null
          title: string
        }
        Insert: {
          course_type?: string | null
          cover_image_url?: string | null
          created_at?: string
          description?: string | null
          id?: string
          instructor_id?: string | null
          program?: string | null
          title: string
        }
        Update: {
          course_type?: string | null
          cover_image_url?: string | null
          created_at?: string
          description?: string | null
          id?: string
          instructor_id?: string | null
          program?: string | null
          title?: string
        }
        Relationships: [
          {
            foreignKeyName: "courses_instructor_id_fkey"
            columns: ["instructor_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      discussion_replies: {
        Row: {
          author_id: string
          body: string
          created_at: string
          id: string
          parent_reply_id: string | null
          topic_id: string
          updated_at: string
        }
        Insert: {
          author_id: string
          body: string
          created_at?: string
          id?: string
          parent_reply_id?: string | null
          topic_id: string
          updated_at?: string
        }
        Update: {
          author_id?: string
          body?: string
          created_at?: string
          id?: string
          parent_reply_id?: string | null
          topic_id?: string
          updated_at?: string
        }
        Relationships: [
          {
            foreignKeyName: "discussion_replies_author_id_fkey"
            columns: ["author_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "discussion_replies_parent_reply_id_fkey"
            columns: ["parent_reply_id"]
            isOneToOne: false
            referencedRelation: "discussion_replies"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "discussion_replies_topic_id_fkey"
            columns: ["topic_id"]
            isOneToOne: false
            referencedRelation: "discussion_topics"
            referencedColumns: ["id"]
          },
        ]
      }
      discussion_topics: {
        Row: {
          author_id: string
          body: string
          course_id: string
          created_at: string
          id: string
          is_locked: boolean
          is_pinned: boolean
          title: string
          updated_at: string
        }
        Insert: {
          author_id: string
          body: string
          course_id: string
          created_at?: string
          id?: string
          is_locked?: boolean
          is_pinned?: boolean
          title: string
          updated_at?: string
        }
        Update: {
          author_id?: string
          body?: string
          course_id?: string
          created_at?: string
          id?: string
          is_locked?: boolean
          is_pinned?: boolean
          title?: string
          updated_at?: string
        }
        Relationships: [
          {
            foreignKeyName: "discussion_topics_author_id_fkey"
            columns: ["author_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "discussion_topics_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
        ]
      }
      enrollments: {
        Row: {
          course_id: string
          enrolled_at: string
          id: string
          status: string
          student_id: string
          withdrawn_at: string | null
        }
        Insert: {
          course_id: string
          enrolled_at?: string
          id?: string
          status?: string
          student_id: string
          withdrawn_at?: string | null
        }
        Update: {
          course_id?: string
          enrolled_at?: string
          id?: string
          status?: string
          student_id?: string
          withdrawn_at?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "enrollments_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "enrollments_student_id_fkey"
            columns: ["student_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      grade_entries: {
        Row: {
          feedback: string | null
          grade_item_id: string
          graded_at: string | null
          graded_by: string | null
          id: string
          is_draft: boolean
          released_at: string | null
          score: number | null
          student_id: string
        }
        Insert: {
          feedback?: string | null
          grade_item_id: string
          graded_at?: string | null
          graded_by?: string | null
          id?: string
          is_draft?: boolean
          released_at?: string | null
          score?: number | null
          student_id: string
        }
        Update: {
          feedback?: string | null
          grade_item_id?: string
          graded_at?: string | null
          graded_by?: string | null
          id?: string
          is_draft?: boolean
          released_at?: string | null
          score?: number | null
          student_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "grade_entries_grade_item_id_fkey"
            columns: ["grade_item_id"]
            isOneToOne: false
            referencedRelation: "grade_items"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "grade_entries_graded_by_fkey"
            columns: ["graded_by"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "grade_entries_student_id_fkey"
            columns: ["student_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      grade_items: {
        Row: {
          course_id: string
          created_at: string
          id: string
          linked_id: string | null
          linked_type: string | null
          max_score: number
          name: string
          order_index: number
          weight_percent: number
        }
        Insert: {
          course_id: string
          created_at?: string
          id?: string
          linked_id?: string | null
          linked_type?: string | null
          max_score?: number
          name: string
          order_index?: number
          weight_percent?: number
        }
        Update: {
          course_id?: string
          created_at?: string
          id?: string
          linked_id?: string | null
          linked_type?: string | null
          max_score?: number
          name?: string
          order_index?: number
          weight_percent?: number
        }
        Relationships: [
          {
            foreignKeyName: "grade_items_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
        ]
      }
      grades: {
        Row: {
          assignment_id: string | null
          feedback: string | null
          graded_at: string
          id: string
          instructor_id: string | null
          is_draft: boolean
          rubric_id: string | null
          rubric_selections: Json | null
          score: number | null
          sent_at: string | null
          student_id: string | null
          submission_id: string | null
        }
        Insert: {
          assignment_id?: string | null
          feedback?: string | null
          graded_at?: string
          id?: string
          instructor_id?: string | null
          is_draft?: boolean
          rubric_id?: string | null
          rubric_selections?: Json | null
          score?: number | null
          sent_at?: string | null
          student_id?: string | null
          submission_id?: string | null
        }
        Update: {
          assignment_id?: string | null
          feedback?: string | null
          graded_at?: string
          id?: string
          instructor_id?: string | null
          is_draft?: boolean
          rubric_id?: string | null
          rubric_selections?: Json | null
          score?: number | null
          sent_at?: string | null
          student_id?: string | null
          submission_id?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "grades_assignment_id_fkey"
            columns: ["assignment_id"]
            isOneToOne: false
            referencedRelation: "assignments"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "grades_instructor_id_fkey"
            columns: ["instructor_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "grades_rubric_id_fkey"
            columns: ["rubric_id"]
            isOneToOne: false
            referencedRelation: "rubrics"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "grades_student_id_fkey"
            columns: ["student_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "grades_submission_id_fkey"
            columns: ["submission_id"]
            isOneToOne: true
            referencedRelation: "submissions"
            referencedColumns: ["id"]
          },
        ]
      }
      instructor_invites: {
        Row: {
          created_at: string
          email: string
          expires_at: string
          id: string
          invited_by: string
          role: string
          token: string
          used_at: string | null
        }
        Insert: {
          created_at?: string
          email: string
          expires_at?: string
          id?: string
          invited_by: string
          role?: string
          token?: string
          used_at?: string | null
        }
        Update: {
          created_at?: string
          email?: string
          expires_at?: string
          id?: string
          invited_by?: string
          role?: string
          token?: string
          used_at?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "instructor_invites_invited_by_fkey"
            columns: ["invited_by"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      landing_content: {
        Row: {
          content_ar: Json
          content_en: Json
          section: string
          updated_at: string | null
          updated_by: string | null
        }
        Insert: {
          content_ar?: Json
          content_en?: Json
          section: string
          updated_at?: string | null
          updated_by?: string | null
        }
        Update: {
          content_ar?: Json
          content_en?: Json
          section?: string
          updated_at?: string | null
          updated_by?: string | null
        }
        Relationships: []
      }
      lessons: {
        Row: {
          course_id: string
          created_at: string
          id: string
          order_index: number
          resource_url: string | null
          title: string
        }
        Insert: {
          course_id: string
          created_at?: string
          id?: string
          order_index?: number
          resource_url?: string | null
          title: string
        }
        Update: {
          course_id?: string
          created_at?: string
          id?: string
          order_index?: number
          resource_url?: string | null
          title?: string
        }
        Relationships: [
          {
            foreignKeyName: "modules_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
        ]
      }
      licenses: {
        Row: {
          active: boolean
          expiry_date: string | null
          id: number
          launch_count: number | null
          max_launches: number | null
          password_hash: string | null
          username: string | null
        }
        Insert: {
          active?: boolean
          expiry_date?: string | null
          id?: number
          launch_count?: number | null
          max_launches?: number | null
          password_hash?: string | null
          username?: string | null
        }
        Update: {
          active?: boolean
          expiry_date?: string | null
          id?: number
          launch_count?: number | null
          max_launches?: number | null
          password_hash?: string | null
          username?: string | null
        }
        Relationships: []
      }
      live_session_attendance: {
        Row: {
          id: string
          marked_at: string | null
          marked_by: string | null
          session_id: string
          status: string
          student_id: string
        }
        Insert: {
          id?: string
          marked_at?: string | null
          marked_by?: string | null
          session_id: string
          status?: string
          student_id: string
        }
        Update: {
          id?: string
          marked_at?: string | null
          marked_by?: string | null
          session_id?: string
          status?: string
          student_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "live_session_attendance_marked_by_fkey"
            columns: ["marked_by"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "live_session_attendance_session_id_fkey"
            columns: ["session_id"]
            isOneToOne: false
            referencedRelation: "live_sessions"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "live_session_attendance_student_id_fkey"
            columns: ["student_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      live_sessions: {
        Row: {
          course_id: string
          created_at: string
          created_by: string | null
          description: string | null
          duration_mins: number
          ended_at: string | null
          external_url: string | null
          id: string
          livekit_room_name: string | null
          mode: string
          recording_url: string | null
          room_url: string | null
          scheduled_at: string | null
          slides_url: string | null
          started_at: string | null
          status: string
          title: string
        }
        Insert: {
          course_id: string
          created_at?: string
          created_by?: string | null
          description?: string | null
          duration_mins?: number
          ended_at?: string | null
          external_url?: string | null
          id?: string
          livekit_room_name?: string | null
          mode?: string
          recording_url?: string | null
          room_url?: string | null
          scheduled_at?: string | null
          slides_url?: string | null
          started_at?: string | null
          status?: string
          title: string
        }
        Update: {
          course_id?: string
          created_at?: string
          created_by?: string | null
          description?: string | null
          duration_mins?: number
          ended_at?: string | null
          external_url?: string | null
          id?: string
          livekit_room_name?: string | null
          mode?: string
          recording_url?: string | null
          room_url?: string | null
          scheduled_at?: string | null
          slides_url?: string | null
          started_at?: string | null
          status?: string
          title?: string
        }
        Relationships: [
          {
            foreignKeyName: "live_sessions_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "live_sessions_created_by_fkey"
            columns: ["created_by"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_budget: {
        Row: {
          above_below: string | null
          actual: number
          created_at: string
          department: string | null
          estimated: number
          id: string
          name: string
          project_id: string
        }
        Insert: {
          above_below?: string | null
          actual?: number
          created_at?: string
          department?: string | null
          estimated?: number
          id?: string
          name?: string
          project_id: string
        }
        Update: {
          above_below?: string | null
          actual?: number
          created_at?: string
          department?: string | null
          estimated?: number
          id?: string
          name?: string
          project_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "majarra_budget_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_budget_categories: {
        Row: {
          actual: number
          created_at: string
          department: string
          estimated: number
          id: string
          name: string
          notes: string | null
          project_id: string
        }
        Insert: {
          actual?: number
          created_at?: string
          department: string
          estimated?: number
          id?: string
          name: string
          notes?: string | null
          project_id: string
        }
        Update: {
          actual?: number
          created_at?: string
          department?: string
          estimated?: number
          id?: string
          name?: string
          notes?: string | null
          project_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "majarra_budget_categories_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_call_sheets: {
        Row: {
          created_at: string
          general_call: string | null
          id: string
          location: string | null
          notes: string | null
          project_id: string
          published: boolean
          schedule_day_id: string | null
          title: string
          weather: string | null
        }
        Insert: {
          created_at?: string
          general_call?: string | null
          id?: string
          location?: string | null
          notes?: string | null
          project_id: string
          published?: boolean
          schedule_day_id?: string | null
          title: string
          weather?: string | null
        }
        Update: {
          created_at?: string
          general_call?: string | null
          id?: string
          location?: string | null
          notes?: string | null
          project_id?: string
          published?: boolean
          schedule_day_id?: string | null
          title?: string
          weather?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "majarra_call_sheets_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "majarra_call_sheets_schedule_day_id_fkey"
            columns: ["schedule_day_id"]
            isOneToOne: false
            referencedRelation: "majarra_schedule_days"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_crew: {
        Row: {
          created_at: string
          department: string | null
          email: string | null
          emergency_contact: string | null
          id: string
          name: string
          name_ar: string | null
          notes: string | null
          phone: string | null
          project_id: string
          role: string | null
          status: string | null
        }
        Insert: {
          created_at?: string
          department?: string | null
          email?: string | null
          emergency_contact?: string | null
          id?: string
          name?: string
          name_ar?: string | null
          notes?: string | null
          phone?: string | null
          project_id: string
          role?: string | null
          status?: string | null
        }
        Update: {
          created_at?: string
          department?: string | null
          email?: string | null
          emergency_contact?: string | null
          id?: string
          name?: string
          name_ar?: string | null
          notes?: string | null
          phone?: string | null
          project_id?: string
          role?: string | null
          status?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "majarra_crew_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_element_tags: {
        Row: {
          block_id: string | null
          created_at: string
          element_id: string
          end_offset: number | null
          id: string
          project_id: string
          quote: string
          scene_id: string | null
          start_offset: number | null
        }
        Insert: {
          block_id?: string | null
          created_at?: string
          element_id: string
          end_offset?: number | null
          id?: string
          project_id: string
          quote?: string
          scene_id?: string | null
          start_offset?: number | null
        }
        Update: {
          block_id?: string | null
          created_at?: string
          element_id?: string
          end_offset?: number | null
          id?: string
          project_id?: string
          quote?: string
          scene_id?: string | null
          start_offset?: number | null
        }
        Relationships: [
          {
            foreignKeyName: "majarra_element_tags_element_id_fkey"
            columns: ["element_id"]
            isOneToOne: false
            referencedRelation: "majarra_elements"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "majarra_element_tags_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_elements: {
        Row: {
          cast_member_id: string | null
          casting_status: string | null
          category: string
          created_at: string
          custom_label: string | null
          description: string | null
          gallery: Json
          id: string
          image_url: string | null
          name: string
          project_id: string
        }
        Insert: {
          cast_member_id?: string | null
          casting_status?: string | null
          category: string
          created_at?: string
          custom_label?: string | null
          description?: string | null
          gallery?: Json
          id?: string
          image_url?: string | null
          name?: string
          project_id: string
        }
        Update: {
          cast_member_id?: string | null
          casting_status?: string | null
          category?: string
          created_at?: string
          custom_label?: string | null
          description?: string | null
          gallery?: Json
          id?: string
          image_url?: string | null
          name?: string
          project_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "majarra_elements_cast_member_id_fkey"
            columns: ["cast_member_id"]
            isOneToOne: false
            referencedRelation: "majarra_crew"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "majarra_elements_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_project_members: {
        Row: {
          created_at: string
          department: string
          email: string | null
          id: string
          name: string
          phone: string | null
          project_id: string
          role: string
          user_id: string | null
        }
        Insert: {
          created_at?: string
          department?: string
          email?: string | null
          id?: string
          name: string
          phone?: string | null
          project_id: string
          role: string
          user_id?: string | null
        }
        Update: {
          created_at?: string
          department?: string
          email?: string | null
          id?: string
          name?: string
          phone?: string | null
          project_id?: string
          role?: string
          user_id?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "majarra_project_members_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_projects: {
        Row: {
          cover_url: string | null
          created_at: string
          genre: string | null
          id: string
          logline: string | null
          owner_id: string
          shoot_days: number | null
          shoot_end: string | null
          shoot_start: string | null
          status: string
          title: string
          title_page: Json
          updated_at: string
        }
        Insert: {
          cover_url?: string | null
          created_at?: string
          genre?: string | null
          id?: string
          logline?: string | null
          owner_id: string
          shoot_days?: number | null
          shoot_end?: string | null
          shoot_start?: string | null
          status?: string
          title: string
          title_page?: Json
          updated_at?: string
        }
        Update: {
          cover_url?: string | null
          created_at?: string
          genre?: string | null
          id?: string
          logline?: string | null
          owner_id?: string
          shoot_days?: number | null
          shoot_end?: string | null
          shoot_start?: string | null
          status?: string
          title?: string
          title_page?: Json
          updated_at?: string
        }
        Relationships: []
      }
      majarra_scenes: {
        Row: {
          cast_ids: string[] | null
          created_at: string
          day_night: string | null
          heading: string
          id: string
          int_ext: string | null
          location: string | null
          notes: string | null
          page_count: number | null
          project_id: string
          scene_number: string
          sort_order: number
          status: string
          synopsis: string | null
        }
        Insert: {
          cast_ids?: string[] | null
          created_at?: string
          day_night?: string | null
          heading: string
          id?: string
          int_ext?: string | null
          location?: string | null
          notes?: string | null
          page_count?: number | null
          project_id: string
          scene_number: string
          sort_order?: number
          status?: string
          synopsis?: string | null
        }
        Update: {
          cast_ids?: string[] | null
          created_at?: string
          day_night?: string | null
          heading?: string
          id?: string
          int_ext?: string | null
          location?: string | null
          notes?: string | null
          page_count?: number | null
          project_id?: string
          scene_number?: string
          sort_order?: number
          status?: string
          synopsis?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "majarra_scenes_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_schedule_days: {
        Row: {
          created_at: string
          day_number: number
          id: string
          location: string | null
          notes: string | null
          project_id: string
          shoot_date: string
        }
        Insert: {
          created_at?: string
          day_number: number
          id?: string
          location?: string | null
          notes?: string | null
          project_id: string
          shoot_date: string
        }
        Update: {
          created_at?: string
          day_number?: number
          id?: string
          location?: string | null
          notes?: string | null
          project_id?: string
          shoot_date?: string
        }
        Relationships: [
          {
            foreignKeyName: "majarra_schedule_days_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_schedule_scenes: {
        Row: {
          id: string
          scene_id: string
          schedule_day_id: string
          sort_order: number
        }
        Insert: {
          id?: string
          scene_id: string
          schedule_day_id: string
          sort_order?: number
        }
        Update: {
          id?: string
          scene_id?: string
          schedule_day_id?: string
          sort_order?: number
        }
        Relationships: [
          {
            foreignKeyName: "majarra_schedule_scenes_scene_id_fkey"
            columns: ["scene_id"]
            isOneToOne: false
            referencedRelation: "majarra_scenes"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "majarra_schedule_scenes_schedule_day_id_fkey"
            columns: ["schedule_day_id"]
            isOneToOne: false
            referencedRelation: "majarra_schedule_days"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_scratchpad: {
        Row: {
          content: string
          id: string
          project_id: string
          updated_at: string
        }
        Insert: {
          content?: string
          id?: string
          project_id: string
          updated_at?: string
        }
        Update: {
          content?: string
          id?: string
          project_id?: string
          updated_at?: string
        }
        Relationships: [
          {
            foreignKeyName: "majarra_scratchpad_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_screenplay: {
        Row: {
          blocks: Json
          id: string
          locked: boolean
          locked_at: string | null
          project_id: string
          updated_at: string
        }
        Insert: {
          blocks?: Json
          id?: string
          locked?: boolean
          locked_at?: string | null
          project_id: string
          updated_at?: string
        }
        Update: {
          blocks?: Json
          id?: string
          locked?: boolean
          locked_at?: string | null
          project_id?: string
          updated_at?: string
        }
        Relationships: [
          {
            foreignKeyName: "majarra_screenplay_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: true
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_screenplay_notes: {
        Row: {
          block_id: string | null
          body: string
          created_at: string
          end_offset: number | null
          id: string
          project_id: string
          quote: string
          start_offset: number | null
        }
        Insert: {
          block_id?: string | null
          body?: string
          created_at?: string
          end_offset?: number | null
          id?: string
          project_id: string
          quote?: string
          start_offset?: number | null
        }
        Update: {
          block_id?: string | null
          body?: string
          created_at?: string
          end_offset?: number | null
          id?: string
          project_id?: string
          quote?: string
          start_offset?: number | null
        }
        Relationships: [
          {
            foreignKeyName: "majarra_screenplay_notes_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_script_versions: {
        Row: {
          blocks: Json
          color: string
          created_at: string
          id: string
          is_lock: boolean
          label: string
          project_id: string
        }
        Insert: {
          blocks?: Json
          color?: string
          created_at?: string
          id?: string
          is_lock?: boolean
          label?: string
          project_id: string
        }
        Update: {
          blocks?: Json
          color?: string
          created_at?: string
          id?: string
          is_lock?: boolean
          label?: string
          project_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "majarra_script_versions_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_shoot_days: {
        Row: {
          created_at: string
          day_number: number
          estimated_hours: number | null
          general_call: string | null
          id: string
          location: string | null
          location_address: string | null
          notes: string | null
          parking: string | null
          project_id: string
          shoot_date: string | null
        }
        Insert: {
          created_at?: string
          day_number?: number
          estimated_hours?: number | null
          general_call?: string | null
          id?: string
          location?: string | null
          location_address?: string | null
          notes?: string | null
          parking?: string | null
          project_id: string
          shoot_date?: string | null
        }
        Update: {
          created_at?: string
          day_number?: number
          estimated_hours?: number | null
          general_call?: string | null
          id?: string
          location?: string | null
          location_address?: string | null
          notes?: string | null
          parking?: string | null
          project_id?: string
          shoot_date?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "majarra_shoot_days_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_shots: {
        Row: {
          angle: string | null
          characters: string[] | null
          created_at: string
          description: string | null
          id: string
          lens: string | null
          movement: string | null
          notes: string | null
          project_id: string
          scene_id: string | null
          shot_number: string
          shot_type: string | null
          status: string
        }
        Insert: {
          angle?: string | null
          characters?: string[] | null
          created_at?: string
          description?: string | null
          id?: string
          lens?: string | null
          movement?: string | null
          notes?: string | null
          project_id: string
          scene_id?: string | null
          shot_number: string
          shot_type?: string | null
          status?: string
        }
        Update: {
          angle?: string | null
          characters?: string[] | null
          created_at?: string
          description?: string | null
          id?: string
          lens?: string | null
          movement?: string | null
          notes?: string | null
          project_id?: string
          scene_id?: string | null
          shot_number?: string
          shot_type?: string | null
          status?: string
        }
        Relationships: [
          {
            foreignKeyName: "majarra_shots_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
        ]
      }
      majarra_strips: {
        Row: {
          created_at: string
          id: string
          project_id: string
          scene_id: string
          shoot_day_id: string | null
          sort_order: number
        }
        Insert: {
          created_at?: string
          id?: string
          project_id: string
          scene_id: string
          shoot_day_id?: string | null
          sort_order?: number
        }
        Update: {
          created_at?: string
          id?: string
          project_id?: string
          scene_id?: string
          shoot_day_id?: string | null
          sort_order?: number
        }
        Relationships: [
          {
            foreignKeyName: "majarra_strips_project_id_fkey"
            columns: ["project_id"]
            isOneToOne: false
            referencedRelation: "majarra_projects"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "majarra_strips_shoot_day_id_fkey"
            columns: ["shoot_day_id"]
            isOneToOne: false
            referencedRelation: "majarra_shoot_days"
            referencedColumns: ["id"]
          },
        ]
      }
      notifications: {
        Row: {
          created_at: string
          id: string
          is_read: boolean
          message: string
          user_id: string
        }
        Insert: {
          created_at?: string
          id?: string
          is_read?: boolean
          message: string
          user_id: string
        }
        Update: {
          created_at?: string
          id?: string
          is_read?: boolean
          message?: string
          user_id?: string
        }
        Relationships: [
          {
            foreignKeyName: "notifications_user_id_fkey"
            columns: ["user_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      old_lessons: {
        Row: {
          audio_url: string | null
          content: string | null
          created_at: string
          file_url: string | null
          id: string
          module_id: string
          order_index: number
          title: string
          video_url: string | null
        }
        Insert: {
          audio_url?: string | null
          content?: string | null
          created_at?: string
          file_url?: string | null
          id?: string
          module_id: string
          order_index?: number
          title: string
          video_url?: string | null
        }
        Update: {
          audio_url?: string | null
          content?: string | null
          created_at?: string
          file_url?: string | null
          id?: string
          module_id?: string
          order_index?: number
          title?: string
          video_url?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "lessons_module_id_fkey"
            columns: ["module_id"]
            isOneToOne: false
            referencedRelation: "lessons"
            referencedColumns: ["id"]
          },
        ]
      }
      plagiarism_reports: {
        Row: {
          ai_probability: number | null
          checked_at: string | null
          created_at: string | null
          error_message: string | null
          id: string
          matches: Json | null
          overall_similarity: number | null
          status: string | null
          submission_id: string | null
        }
        Insert: {
          ai_probability?: number | null
          checked_at?: string | null
          created_at?: string | null
          error_message?: string | null
          id?: string
          matches?: Json | null
          overall_similarity?: number | null
          status?: string | null
          submission_id?: string | null
        }
        Update: {
          ai_probability?: number | null
          checked_at?: string | null
          created_at?: string | null
          error_message?: string | null
          id?: string
          matches?: Json | null
          overall_similarity?: number | null
          status?: string | null
          submission_id?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "plagiarism_reports_submission_id_fkey"
            columns: ["submission_id"]
            isOneToOne: true
            referencedRelation: "submissions"
            referencedColumns: ["id"]
          },
        ]
      }
      portfolio_items: {
        Row: {
          created_at: string
          description: string | null
          id: string
          is_public: boolean
          media_type: string | null
          media_url: string | null
          student_id: string
          title: string
        }
        Insert: {
          created_at?: string
          description?: string | null
          id?: string
          is_public?: boolean
          media_type?: string | null
          media_url?: string | null
          student_id: string
          title: string
        }
        Update: {
          created_at?: string
          description?: string | null
          id?: string
          is_public?: boolean
          media_type?: string | null
          media_url?: string | null
          student_id?: string
          title?: string
        }
        Relationships: [
          {
            foreignKeyName: "portfolio_items_student_id_fkey"
            columns: ["student_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      programs: {
        Row: {
          code: string
          color: string | null
          created_at: string | null
          description: string | null
          icon: string | null
          id: string
          is_active: boolean | null
          name: string
        }
        Insert: {
          code: string
          color?: string | null
          created_at?: string | null
          description?: string | null
          icon?: string | null
          id?: string
          is_active?: boolean | null
          name: string
        }
        Update: {
          code?: string
          color?: string | null
          created_at?: string | null
          description?: string | null
          icon?: string | null
          id?: string
          is_active?: boolean | null
          name?: string
        }
        Relationships: []
      }
      quiz_attempts: {
        Row: {
          answers: Json
          id: string
          is_draft: boolean
          max_score: number | null
          quiz_id: string
          released_at: string | null
          score: number | null
          started_at: string
          student_id: string
          submitted_at: string | null
        }
        Insert: {
          answers?: Json
          id?: string
          is_draft?: boolean
          max_score?: number | null
          quiz_id: string
          released_at?: string | null
          score?: number | null
          started_at?: string
          student_id: string
          submitted_at?: string | null
        }
        Update: {
          answers?: Json
          id?: string
          is_draft?: boolean
          max_score?: number | null
          quiz_id?: string
          released_at?: string | null
          score?: number | null
          started_at?: string
          student_id?: string
          submitted_at?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "quiz_attempts_quiz_id_fkey"
            columns: ["quiz_id"]
            isOneToOne: false
            referencedRelation: "quizzes"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "quiz_attempts_student_id_fkey"
            columns: ["student_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      quiz_questions: {
        Row: {
          char_limit: number | null
          correct_answer: string | null
          id: string
          options: Json | null
          order_index: number
          points: number
          question_text: string
          quiz_id: string
          type: string
        }
        Insert: {
          char_limit?: number | null
          correct_answer?: string | null
          id?: string
          options?: Json | null
          order_index?: number
          points?: number
          question_text: string
          quiz_id: string
          type: string
        }
        Update: {
          char_limit?: number | null
          correct_answer?: string | null
          id?: string
          options?: Json | null
          order_index?: number
          points?: number
          question_text?: string
          quiz_id?: string
          type?: string
        }
        Relationships: [
          {
            foreignKeyName: "quiz_questions_quiz_id_fkey"
            columns: ["quiz_id"]
            isOneToOne: false
            referencedRelation: "quizzes"
            referencedColumns: ["id"]
          },
        ]
      }
      quizzes: {
        Row: {
          course_id: string
          created_at: string
          description: string | null
          due_date: string | null
          id: string
          is_published: boolean
          max_attempts: number | null
          randomize_questions: boolean
          time_limit_mins: number | null
          title: string
        }
        Insert: {
          course_id: string
          created_at?: string
          description?: string | null
          due_date?: string | null
          id?: string
          is_published?: boolean
          max_attempts?: number | null
          randomize_questions?: boolean
          time_limit_mins?: number | null
          title: string
        }
        Update: {
          course_id?: string
          created_at?: string
          description?: string | null
          due_date?: string | null
          id?: string
          is_published?: boolean
          max_attempts?: number | null
          randomize_questions?: boolean
          time_limit_mins?: number | null
          title?: string
        }
        Relationships: [
          {
            foreignKeyName: "quizzes_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
        ]
      }
      rubrics: {
        Row: {
          cells: Json
          course_id: string | null
          created_at: string | null
          created_by: string | null
          criteria: Json
          description: string | null
          id: string
          levels: Json
          title: string
          updated_at: string | null
        }
        Insert: {
          cells?: Json
          course_id?: string | null
          created_at?: string | null
          created_by?: string | null
          criteria?: Json
          description?: string | null
          id?: string
          levels?: Json
          title: string
          updated_at?: string | null
        }
        Update: {
          cells?: Json
          course_id?: string | null
          created_at?: string | null
          created_by?: string | null
          criteria?: Json
          description?: string | null
          id?: string
          levels?: Json
          title?: string
          updated_at?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "rubrics_course_id_fkey"
            columns: ["course_id"]
            isOneToOne: false
            referencedRelation: "courses"
            referencedColumns: ["id"]
          },
        ]
      }
      submission_fingerprints: {
        Row: {
          created_at: string | null
          fingerprints: number[]
          id: string
          submission_id: string | null
          word_count: number | null
        }
        Insert: {
          created_at?: string | null
          fingerprints: number[]
          id?: string
          submission_id?: string | null
          word_count?: number | null
        }
        Update: {
          created_at?: string | null
          fingerprints?: number[]
          id?: string
          submission_id?: string | null
          word_count?: number | null
        }
        Relationships: [
          {
            foreignKeyName: "submission_fingerprints_submission_id_fkey"
            columns: ["submission_id"]
            isOneToOne: true
            referencedRelation: "submissions"
            referencedColumns: ["id"]
          },
        ]
      }
      submissions: {
        Row: {
          assignment_id: string
          audio_url: string | null
          file_url: string | null
          id: string
          link_url: string | null
          notes: string | null
          student_id: string
          submitted_at: string
          text_content: string | null
          video_url: string | null
        }
        Insert: {
          assignment_id: string
          audio_url?: string | null
          file_url?: string | null
          id?: string
          link_url?: string | null
          notes?: string | null
          student_id: string
          submitted_at?: string
          text_content?: string | null
          video_url?: string | null
        }
        Update: {
          assignment_id?: string
          audio_url?: string | null
          file_url?: string | null
          id?: string
          link_url?: string | null
          notes?: string | null
          student_id?: string
          submitted_at?: string
          text_content?: string | null
          video_url?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "submissions_assignment_id_fkey"
            columns: ["assignment_id"]
            isOneToOne: false
            referencedRelation: "assignments"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "submissions_student_id_fkey"
            columns: ["student_id"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
      topics: {
        Row: {
          content: string | null
          created_at: string
          file_name: string | null
          file_size: number | null
          id: string
          lesson_id: string
          mime_type: string | null
          order_index: number
          title: string
          type: string
          url: string | null
        }
        Insert: {
          content?: string | null
          created_at?: string
          file_name?: string | null
          file_size?: number | null
          id?: string
          lesson_id: string
          mime_type?: string | null
          order_index?: number
          title: string
          type?: string
          url?: string | null
        }
        Update: {
          content?: string | null
          created_at?: string
          file_name?: string | null
          file_size?: number | null
          id?: string
          lesson_id?: string
          mime_type?: string | null
          order_index?: number
          title?: string
          type?: string
          url?: string | null
        }
        Relationships: [
          {
            foreignKeyName: "topics_lesson_id_fkey"
            columns: ["lesson_id"]
            isOneToOne: false
            referencedRelation: "lessons"
            referencedColumns: ["id"]
          },
        ]
      }
      users: {
        Row: {
          avatar_url: string | null
          bio: string | null
          created_at: string
          email: string | null
          full_name: string | null
          id: string
          is_verified: boolean
          linkedin_url: string | null
          program: string | null
          program_id: string | null
          qualifications: string[] | null
          role: string
          verified_at: string | null
          verified_by: string | null
          website_url: string | null
          years_experience: number | null
        }
        Insert: {
          avatar_url?: string | null
          bio?: string | null
          created_at?: string
          email?: string | null
          full_name?: string | null
          id: string
          is_verified?: boolean
          linkedin_url?: string | null
          program?: string | null
          program_id?: string | null
          qualifications?: string[] | null
          role?: string
          verified_at?: string | null
          verified_by?: string | null
          website_url?: string | null
          years_experience?: number | null
        }
        Update: {
          avatar_url?: string | null
          bio?: string | null
          created_at?: string
          email?: string | null
          full_name?: string | null
          id?: string
          is_verified?: boolean
          linkedin_url?: string | null
          program?: string | null
          program_id?: string | null
          qualifications?: string[] | null
          role?: string
          verified_at?: string | null
          verified_by?: string | null
          website_url?: string | null
          years_experience?: number | null
        }
        Relationships: [
          {
            foreignKeyName: "users_program_id_fkey"
            columns: ["program_id"]
            isOneToOne: false
            referencedRelation: "programs"
            referencedColumns: ["id"]
          },
          {
            foreignKeyName: "users_verified_by_fkey"
            columns: ["verified_by"]
            isOneToOne: false
            referencedRelation: "users"
            referencedColumns: ["id"]
          },
        ]
      }
    }
    Views: {
      [_ in never]: never
    }
    Functions: {
      get_my_role: { Args: never; Returns: string }
      increment_launch_count: {
        Args: { p_username: string }
        Returns: undefined
      }
      majarra_can_read: { Args: { pid: string }; Returns: boolean }
      majarra_can_write: { Args: { pid: string }; Returns: boolean }
      majarra_claim_invites: { Args: never; Returns: undefined }
      majarra_owns_project: { Args: { pid: string }; Returns: boolean }
    }
    Enums: {
      [_ in never]: never
    }
    CompositeTypes: {
      [_ in never]: never
    }
  }
}

type DatabaseWithoutInternals = Omit<Database, "__InternalSupabase">

type DefaultSchema = DatabaseWithoutInternals[Extract<keyof Database, "public">]

export type Tables<
  DefaultSchemaTableNameOrOptions extends
    | keyof (DefaultSchema["Tables"] & DefaultSchema["Views"])
    | { schema: keyof DatabaseWithoutInternals },
  TableName extends DefaultSchemaTableNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals
  }
    ? keyof (DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"] &
        DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Views"])
    : never = never,
> = DefaultSchemaTableNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals
}
  ? (DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"] &
      DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Views"])[TableName] extends {
      Row: infer R
    }
    ? R
    : never
  : DefaultSchemaTableNameOrOptions extends keyof (DefaultSchema["Tables"] &
        DefaultSchema["Views"])
    ? (DefaultSchema["Tables"] &
        DefaultSchema["Views"])[DefaultSchemaTableNameOrOptions] extends {
        Row: infer R
      }
      ? R
      : never
    : never

export type TablesInsert<
  DefaultSchemaTableNameOrOptions extends
    | keyof DefaultSchema["Tables"]
    | { schema: keyof DatabaseWithoutInternals },
  TableName extends DefaultSchemaTableNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals
  }
    ? keyof DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"]
    : never = never,
> = DefaultSchemaTableNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals
}
  ? DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"][TableName] extends {
      Insert: infer I
    }
    ? I
    : never
  : DefaultSchemaTableNameOrOptions extends keyof DefaultSchema["Tables"]
    ? DefaultSchema["Tables"][DefaultSchemaTableNameOrOptions] extends {
        Insert: infer I
      }
      ? I
      : never
    : never

export type TablesUpdate<
  DefaultSchemaTableNameOrOptions extends
    | keyof DefaultSchema["Tables"]
    | { schema: keyof DatabaseWithoutInternals },
  TableName extends DefaultSchemaTableNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals
  }
    ? keyof DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"]
    : never = never,
> = DefaultSchemaTableNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals
}
  ? DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"][TableName] extends {
      Update: infer U
    }
    ? U
    : never
  : DefaultSchemaTableNameOrOptions extends keyof DefaultSchema["Tables"]
    ? DefaultSchema["Tables"][DefaultSchemaTableNameOrOptions] extends {
        Update: infer U
      }
      ? U
      : never
    : never

export type Enums<
  DefaultSchemaEnumNameOrOptions extends
    | keyof DefaultSchema["Enums"]
    | { schema: keyof DatabaseWithoutInternals },
  EnumName extends DefaultSchemaEnumNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals
  }
    ? keyof DatabaseWithoutInternals[DefaultSchemaEnumNameOrOptions["schema"]]["Enums"]
    : never = never,
> = DefaultSchemaEnumNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals
}
  ? DatabaseWithoutInternals[DefaultSchemaEnumNameOrOptions["schema"]]["Enums"][EnumName]
  : DefaultSchemaEnumNameOrOptions extends keyof DefaultSchema["Enums"]
    ? DefaultSchema["Enums"][DefaultSchemaEnumNameOrOptions]
    : never

export type CompositeTypes<
  PublicCompositeTypeNameOrOptions extends
    | keyof DefaultSchema["CompositeTypes"]
    | { schema: keyof DatabaseWithoutInternals },
  CompositeTypeName extends PublicCompositeTypeNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals
  }
    ? keyof DatabaseWithoutInternals[PublicCompositeTypeNameOrOptions["schema"]]["CompositeTypes"]
    : never = never,
> = PublicCompositeTypeNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals
}
  ? DatabaseWithoutInternals[PublicCompositeTypeNameOrOptions["schema"]]["CompositeTypes"][CompositeTypeName]
  : PublicCompositeTypeNameOrOptions extends keyof DefaultSchema["CompositeTypes"]
    ? DefaultSchema["CompositeTypes"][PublicCompositeTypeNameOrOptions]
    : never

export const Constants = {
  public: {
    Enums: {},
  },
} as const
