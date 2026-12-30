<?php

namespace App\Http\Controllers\rcms;

use App\Http\Controllers\Controller;
use App\Models\RecordNumber;
use App\Models\RootAuditTrial;
use App\Models\RoleGroup;
use Illuminate\Support\Facades\DB;
use App\Models\RiskAssesmentGrid;
use App\Models\RootCauseAnalysis;
use App\Models\RootCauseAnalysesGrid;
use App\Models\RootCauseAnalysisHistory;
use App\Models\CapaAuditTrial;
use App\Models\ActionItemHistory;
use App\Models\ExtensionNewAuditTrail;
use App\Models\Capa;
use App\Models\CapaGrid;
use App\Models\extension_new;
use App\Models\ActionItem;
use App\Models\OpenStage;
use App\Models\User;
use App\Jobs\SendMail;
use Illuminate\Support\Facades\Session;
use Helpers;
use Illuminate\Support\Facades\Mail;
use App\Models\RootcauseAnalysisDocDetails;
use Carbon\Carbon;
use PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class RootCauseController extends Controller
{
    public function rootcause()
    {
        // $record_number = ((RecordNumber::first()->value('counter')) + 1);
       //   $record_number = str_pad($record_number, 4, '0', STR_PAD_LEFT);
        
        $currentDate = Carbon::now();
        $formattedDate = $currentDate->addDays(30);
        $due_date = $formattedDate->format('Y-m-d');
        return view("frontend.forms.root-cause-analysis", compact('due_date',));
    }

    public function root_store(Request $request)
    {

        $lastDocument = 'Null';
        if (!$request->short_description) {
            toastr()->error("Short description is required");
            return redirect()->back();
        }

        //  $lastRCA = RootCauseAnalysis::orderBy('record', 'desc')->first();
        // $record_number = $lastRCA ? $lastRCA->record + 1 : 1;

        $lastRecord = RootCauseAnalysis::whereYear('created_at', now()->year)->max(DB::raw('CAST(record AS UNSIGNED)'));
        $record = $record_number = ((int) $lastRecord) + 1;

        $root = new RootCauseAnalysis();
        $root->form_type = "Root-cause-analysis";
        $root->parent_id = $request->parent_id;
        $root->record= $record_number;

        
        $root->parent_type = $request->parent_type;
        $root->originator_id = $request->originator_id;
        $root->date_opened = $request->date_opened;
        $root->division_id = $request->division_id;
        $root->division_code = $request->division_code;
        // dd($root->division_id);
        $root->priority_level = $request->priority_level;
        $root->severity_level = $request->severity_level;
        $root->short_description = ($request->short_description);
        $root->assigned_to = $request->assigned_to;
        $root->assign_to = $request->assign_to;
        $root->root_cause_description = $request->root_cause_description;
        $root->due_date = $request->due_date;
        $root->cft_comments_new = $request->cft_comments_new;
        $root->root_cause_Others = $request->root_cause_Others;

        $root->hod_final_comments = $request->hod_final_comments;
        $root->qa_final_comments = $request->qa_final_comments;
        $root->qah_final_comments = $request->qah_final_comments;
        $root->hod_comments = $request->hod_comments;
        $root->Type = $request->Type;

        $root->investigators = $request->investigators;
        // $root->investigators = implode(',', $request->investigators);
        $root->initiated_through = $request->initiated_through;
        $root->initiated_if_other = $request->initiated_if_other;
        $root->department = $request->department;
        // $root->department = implode(',', $request->departments);
        $root->description = ($request->description);
        $root->comments = ($request->comments);
        $root->related_url = ($request->related_url);
        $root->root_cause_methodology = implode(',', $request->root_cause_methodology);
        //Fishbone or Ishikawa Diagram
        if (!empty($request->measurement)) {
            $root->measurement = serialize($request->measurement);
        }
        if (!empty($request->materials)) {
            $root->materials = serialize($request->materials);
        }
        if (!empty($request->environment)) {
            $root->environment = serialize($request->environment);
        }
        if (!empty($request->manpower)) {
            $root->manpower = serialize($request->manpower);
        }
        if (!empty($request->machine)) {
            $root->machine = serialize($request->machine);
        }
        if (!empty($request->methods)) {
            $root->methods = serialize($request->methods);
        }
        $root->problem_statement = ($request->problem_statement);
        // Why-Why Chart (Launch Instruction) Problem Statement
        if (!empty($request->why_problem_statement)) {
            $root->why_problem_statement = $request->why_problem_statement;
        }
        if (!empty($request->why_1)) {
            $root->why_1 = serialize($request->why_1);
        }
        if (!empty($request->why_2)) {
            $root->why_2 = serialize($request->why_2);
        }
        if (!empty($request->why_3)) {
            $root->why_3 = serialize($request->why_3);
        }
        if (!empty($request->why_4)) {
            $root->why_4 = serialize($request->why_4);
        }
        if (!empty($request->why_5)) {
            $root->why_5 = serialize($request->why_5);
        }
        if (!empty($request->why_root_cause)) {
            $root->why_root_cause = $request->why_root_cause;
        }


        $whyData = [];
        if (!empty($request->why_questions) && !empty($request->why_answers)) {
            foreach ($request->why_questions as $index => $question) {
                $whyData[] = [
                    'question' => $question,
                    'answer' => $request->why_answers[$index] ?? '',
                ];
            }
        }
        $root->why_data = !empty($whyData) ? serialize($whyData) : null;

        // Is/Is Not Analysis (Launch Instruction)
        $root->what_will_be = ($request->what_will_be);
        $root->what_will_not_be = ($request->what_will_not_be);
        $root->what_rationable = ($request->what_rationable);

        $root->where_will_be = ($request->where_will_be);
        $root->where_will_not_be = ($request->where_will_not_be);
        $root->where_rationable = ($request->where_rationable);

        $root->when_will_be = ($request->when_will_be);
        $root->when_will_not_be = ($request->when_will_not_be);
        $root->when_rationable = ($request->when_rationable);

        $root->coverage_will_be = ($request->coverage_will_be);
        $root->coverage_will_not_be = ($request->coverage_will_not_be);
        $root->coverage_rationable = ($request->coverage_rationable);

        $root->who_will_be = ($request->who_will_be);
        $root->who_will_not_be = ($request->who_will_not_be);
        $root->who_rationable = ($request->who_rationable);

        $root->investigation_summary = ($request->investigation_summary);
        // $root->zone = ($request->zone);
        // $root->country = ($request->country);
        // $root->state = ($request->state);
        // $root->city = ($request->city);
        $root->submitted_by = ($request->submitted_by);

        if (!empty($request->Root_Cause_Category)) {
            $root->Root_Cause_Category = serialize($request->Root_Cause_Category);
        }
        if (!empty($request->Root_Cause_Sub_Category)) {
            $root->Root_Cause_Sub_Category = serialize($request->Root_Cause_Sub_Category);
        }
        if (!empty($request->Probability)) {
            $root->Probability = serialize($request->Probability);
        }
        if (!empty($request->Remarks)) {
            $root->Remarks = serialize($request->Remarks);
        }

        if (!empty($request->initial_rpn)) {
            $root->initial_rpn = serialize($root->initial_rpn);
        }

        // Inference

        if (!empty($request->inference_type)) {
            $root->inference_type = serialize($request->inference_type);
        }
        if (!empty($request->inference_remarks)) {
            $root->inference_remarks = serialize($request->inference_remarks);
        }


        // $root->record = ((RecordNumber::first()->value('counter')) + 1);
        $root->initiator_id = Auth::user()->id;
        $root->division_code = $request->division_code;
        $root->intiation_date = $request->intiation_date;
        $root->initiator_Group = $request->initiator_Group;
        
        $root->initiator_group_code = $request->initiator_group_code;
        $root->short_description = $request->short_description;
        $root->due_date = $request->due_date;
        $root->assign_to = $request->assign_to;
        $root->Sample_Types = $request->Sample_Types;
        if (!empty($request->root_cause_initial_attachment)) {
            $files = [];
            if ($request->hasfile('root_cause_initial_attachment')) {
                foreach ($request->file('root_cause_initial_attachment') as $file) {
                    $name = $request->name . 'initial_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->root_cause_initial_attachment = json_encode($files);
        }
        if (!empty($request->investigation_attachment)) {
            $files = [];
            if ($request->hasfile('investigation_attachment')) {
                foreach ($request->file('investigation_attachment') as $file) {
                    $name = $request->name . 'other_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->investigation_attachment = json_encode($files);
        }
        if (!empty($request->cft_attchament_new)) {
            $files = [];
            if ($request->hasfile('cft_attchament_new')) {
                foreach ($request->file('cft_attchament_new') as $file) {
                    $name = $request->name . 'initial_qa_cqa_review_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->cft_attchament_new = json_encode($files);
        }

        //Failure Mode and Effect Analysis+

        if (!empty($request->risk_factor)) {
            $root->risk_factor = serialize($request->risk_factor);
        }
        if (!empty($request->risk_element)) {
            $root->risk_element = serialize($request->risk_element);
        }
        if (!empty($request->problem_cause)) {
            $root->problem_cause = serialize($request->problem_cause);
        }
        if (!empty($request->existing_risk_control)) {
            $root->existing_risk_control = serialize($request->existing_risk_control);
        }
        if (!empty($request->initial_severity)) {
            $root->initial_severity = serialize($request->initial_severity);
        }
        if (!empty($request->initial_detectability)) {
            $root->initial_detectability = serialize($request->initial_detectability);
        }
        if (!empty($request->initial_probability)) {
            $root->initial_probability = serialize($request->initial_probability);
        }
        if (!empty($request->initial_rpn)) {
            $root->initial_rpn = serialize($request->initial_rpn);
        }

        if (!empty($request->risk_control_measure)) {
            $root->risk_control_measure = serialize($request->risk_control_measure);
        }
        if (!empty($request->residual_severity)) {
            $root->residual_severity = serialize($request->residual_severity);
        }
        if (!empty($request->residual_probability)) {
            $root->residual_probability = serialize($request->residual_probability);
        }
        if (!empty($request->residual_detectability)) {
            $root->residual_detectability = serialize($request->residual_detectability);
        }
        if (!empty($request->residual_rpn)) {
            $root->residual_rpn = serialize($request->residual_rpn);
        }
       if (!empty($request->risk_acceptance)) {
            $root->risk_acceptance = serialize($request->risk_acceptance);
        }
        if (!empty($request->risk_acceptance2)) {
            $root->risk_acceptance2 = serialize($request->risk_acceptance2);
        }
        if (!empty($request->mitigation_proposal)) {
            $root->mitigation_proposal = serialize($request->mitigation_proposal);
        }

    
        //observation changes
        $root->objective = $request->objective;
        $root->scope = $request->scope;
        $root->problem_statement_rca = $request->problem_statement_rca;
        $root->requirement = $request->requirement;
        $root->immediate_action = $request->immediate_action;
        $root->investigation_team = implode(',', $request->investigation_team);
        $investigation_teamIdsArray = explode(',', $root->investigation_team);
        $investigation_teamNames = User::whereIn('id', $investigation_teamIdsArray)->pluck('name')->toArray();
        $investigation_teamNamesString = implode(', ', $investigation_teamNames);
        $root->investigation_tool = $request->investigation_tool;
        $root->root_cause = $request->root_cause;

        $root->impact_risk_assessment = $request->impact_risk_assessment;
        $root->capa = $request->capa;
        // $root->root_cause_description_rca = $request->root_cause_description_rca;
        $root->investigation_summary_rca = $request->investigation_summary_rca;

        $root->qa_reviewer = $request->qa_reviewer;

        if (!empty($request->root_cause_initial_attachment_rca)) {
            $files = [];
            if ($request->hasfile('root_cause_initial_attachment_rca')) {
                foreach ($request->file('root_cause_initial_attachment_rca') as $file) {
                    $name = $request->name . 'investigation_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->root_cause_initial_attachment_rca = json_encode($files);
        }
        if (!empty($request->qah_final_attachments)) {
            $files = [];
            if ($request->hasfile('qah_final_attachments')) {
                foreach ($request->file('qah_final_attachments') as $file) {
                    $name = $request->name . 'qah_cqah__designee_final_approval_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->qah_final_attachments = json_encode($files);
        }
        if (!empty($request->hod_attachments)) {
            $files = [];
            if ($request->hasfile('hod_attachments')) {
                foreach ($request->file('hod_attachments') as $file) {
                    $name = $request->name . 'hod_review_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->hod_attachments = json_encode($files);
        }
        if (!empty($request->hod_final_attachments)) {
            $files = [];
            if ($request->hasfile('hod_final_attachments')) {
                foreach ($request->file('hod_final_attachments') as $file) {
                    $name = $request->name . 'hod_final_review_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->hod_final_attachments = json_encode($files);
        }
        if (!empty($request->qa_final_attachments)) {
            $files = [];
            if ($request->hasfile('qa_final_attachments')) {
                foreach ($request->file('qa_final_attachments') as $file) {
                    $name = $request->name . 'qa_final_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->qa_final_attachments = json_encode($files);
        }


        $root->status = 'Opened';
        $root->stage = 1;
        $root->save();
        // -------------------------------------------------------
        $record = RecordNumber::first();
        $record->counter = ((RecordNumber::first()->value('counter')) + 1);

        $record->update();




        if (!empty($root->record)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Record Number';
            $history->previous = "Null";
            $history->current = Helpers::getDivisionName(session()->get('division')) . "/RCA/" . Helpers::year($root->created_at) . "/" . str_pad($root->record, 4, '0', STR_PAD_LEFT);
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->division_code)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Site/Location Code';
            $history->previous = "Null";
            $history->current = $root->division_code;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->originator_id)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Initiator';
            $history->previous = "Null";
            $history->current = $request->originator_id;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->intiation_date)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Date Of Initiation';
            $history->previous = "Null";
            $history->current =  Helpers::getdateFormat($request->intiation_date);
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->initiator_group_code)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Initiator Department Code';
            $history->previous = "Null";
            $history->current = $root->initiator_group_code;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->initiator_Group)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Initiator Department';
            $history->previous = "Null";
            $history->current =  Helpers::getUsersDepartmentName(Auth::user()->departmentid);
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->short_description)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Short Description';
            $history->previous = "Null";
            $history->current = $root->short_description;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        // if (!empty($request->severity_level)) {
        //     $history = new RootAuditTrial();
        //     $history->root_id = $root->id;
        //     $history->activity_type = 'Severity Level';
        //     $history->previous = "Null";
        //     $history->current =   $root->severity_level;
        //     $history->comment = "Not Applicable";
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $root->status;
        //     $history->change_to =   "Opened";
        //     $history->change_from = "Initiation";
        //     $history->action_name = 'Create';
        //     $history->save();
        // }

        if (!empty($request->assign_to)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = ' Name of Responsible department Head';
            $history->previous = "Null";
            $history->current = Helpers::getInitiatorName($root->assign_to);
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->qa_reviewer)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'QA Reviewer';
            $history->previous = "Null";
            $history->current =  Helpers::getInitiatorName($root->qa_reviewer);
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->due_date)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Due Date';
            $history->previous = "Null";
            $history->current =  Helpers::getdateFormat($root->due_date);
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->initiated_through)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Initiated Through';
            $history->previous = "Null";
            $history->current =  $root->initiated_through;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->initiated_if_other)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Others';
            $history->previous = "Null";
            $history->current =  $root->initiated_if_other;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        // if (!empty($request->Type)) {
        //     $history = new RootAuditTrial();
        //     $history->root_id = $root->id;
        //     $history->activity_type = 'Type';
        //     $history->previous = "Null";
        //     $history->current =  $root->Type;
        //     $history->comment = "Not Applicable";
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $root->status;
        //     $history->change_to =   "Opened";
        //     $history->change_from = "Initiation";
        //     $history->action_name = 'Create';
        //     $history->save();
        // }

        if (!empty($request->priority_level)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Priority-Level';
            $history->previous = "Null";
            $history->current =  $root->priority_level;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->department)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Responsible Department';
            $history->previous = "Null";
            $history->current =   $root->department;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->description)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Description';
            $history->previous = "Null";
            $history->current =  $root->description;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->comments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Comments';
            $history->previous = "Null";
            $history->current =  $root->comments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }
        if (!empty($request->investigation_attachment)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Attachment';
            $history->previous = "Null";
            $history->current =  $root->investigation_attachment;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }
        if (!empty($request->root_cause_Others)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Others';
            $history->previous = "Null";
            $history->current =  $root->root_cause_Others;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }


        if (!empty($request->root_cause_initial_attachment)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Initial Attachment';
            $history->previous = "Null";
            $history->current =  empty($root->root_cause_initial_attachment) ? null : $root->root_cause_initial_attachment;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->objective)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Objective';
            $history->previous = "Null";
            $history->current =  $root->objective;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->scope)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Scope';
            $history->previous = "Null";
            $history->current =  $root->scope;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->problem_statement_rca)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Problem Statement';
            $history->previous = "Null";
            $history->current =  $root->problem_statement_rca;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->requirement)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Background';
            $history->previous = "Null";
            $history->current =  $root->requirement;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->immediate_action)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Immediate Action';
            $history->previous = "Null";
            $history->current =  $root->immediate_action;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($root->investigation_team)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Investigation Team';
            $history->previous = "Null";
            $history->current =  $root->investigation_teamNamesString;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->related_url)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Related URL';
            $history->previous = "Null";
            $history->current =  $root->related_url;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }


        $lastDocument = RootAuditTrial::where('root_id', $root->id)->orderBy('created_at', 'desc')->first();

        if ($lastDocument->root_cause_methodology != $root->root_cause_methodology || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Root Cause Methodology';
            $history->previous = $lastDocument->root_cause_methodology;
            $history->current = $root->root_cause_methodology;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->cft_comments_new)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Initial QA/CQA Review Comments';
            $history->previous = "Null";
            $history->current =  $root->cft_comments_new;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->cft_attchament_new)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Initial QA/CQA Review Attachment';
            $history->previous = "Null";
            $history->current =  $root->cft_attchament_new;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->root_cause)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Root Cause';
            $history->previous = "Null";
            $history->current =  $root->root_cause;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->impact_risk_assessment)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Impact / Risk Assessment';
            $history->previous = "Null";
            $history->current =  $root->impact_risk_assessment;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->capa)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'CAPA';
            $history->previous = "Null";
            $history->current =  $root->capa;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        // if (!empty($request->root_cause_description_rca)) {
        //     $history = new RootAuditTrial();
        //     $history->root_id = $root->id;
        //     $history->activity_type = 'Root Cause Description';
        //     $history->previous = "Null";
        //     $history->current =  $root->root_cause_description_rca;
        //     $history->comment = "Not Applicable";
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $root->status;
        //     $history->change_to =   "Opened";
        //     $history->change_from = "Initiation";
        //     $history->action_name = 'Create';
        //     $history->save();
        // }

        if (!empty($request->investigation_summary_rca)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Investigation Summary';
            $history->previous = "Null";
            $history->current =  $root->investigation_summary_rca;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->root_cause_initial_attachment_rca)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'Investigation Attachment';
            $history->previous = "Null";
            $history->current =  $root->root_cause_initial_attachment_rca;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->hod_final_comments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'HOD Final Review Comments';
            $history->previous = "Null";
            $history->current =  $root->hod_final_comments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        // if(!empty($request->Inference))
        // {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $root->id;
        //     $history->activity_type = 'Inference';
        //     $history->previous = "Null";
        //     $history->current =  $root->Inference;
        //     $history->comment = "Not Applicable";
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $root->status;
        //     $history->change_to =   "Opened";
        //    $history->change_from = "Initiation";
        //     $history->action_name = 'Create';

        //     $history->save();

        // }

        if (!empty($request->hod_final_attachments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'HOD Final Review Attachment';
            $history->previous = "Null";
            $history->current =  $root->hod_final_attachments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->qa_final_comments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'QA/CQA Final Review Comments';
            $history->previous = "Null";
            $history->current =  $root->qa_final_comments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->qa_final_attachments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'QA/CQA Final Review Attachment';
            $history->previous = "Null";
            $history->current =  $root->qa_final_attachments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->qah_final_comments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'QAH/CQAH/designee Final Approval Comments ';
            $history->previous = "Null";
            $history->current =  $root->qah_final_comments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }  if (!empty($request->hod_comments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'HOD Review Comment ';
            $history->previous = "Null";
            $history->current =  $root->hod_comments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }

        if (!empty($request->qah_final_attachments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'QAH/CQAH/designee Final Approval Attachments';
            $history->previous = "Null";
            $history->current =  $root->qah_final_attachments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }
        if (!empty($request->hod_attachments)) {
            $history = new RootAuditTrial();
            $history->root_id = $root->id;
            $history->activity_type = 'HOD Review Attachments';
            $history->previous = "Null";
            $history->current =  $root->hod_attachments;
            $history->comment = "Not Applicable";
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $root->status;
            $history->change_to =   "Opened";
            $history->change_from = "Initiation";
            $history->action_name = 'Create';
            $history->save();
        }



        //--------------------------------------------------------------------------
        // $lastDocument = RootAuditTrial::where('root_id', $root->id)->orderBy('created_at', 'desc')->first();


        // $failure_mode_grid = [
        //     'risk_factor' => 'Risk Factor',
        //     'risk_element' => 'Risk element',
        //     'problem_cause' => 'Probable cause of risk element',
        //     'existing_risk_control' => 'Existing Risk Controls',
        //     'initial_severity' => 'Initial Severity',
        //     'initial_probability' => 'Initial Probability',
        //     'initial_detectability' => 'Initial Detectability',
        //     'initial_rpn' => 'Initial RPN',
        //     'risk_acceptance' => 'Risk Acceptance',
        //     'risk_control_measure' => 'Proposed Additional Risk control measure',
        //     'residual_severity' => 'Residual Severity',
        //     'residual_probability' => 'Residual Probability',
        //     'residual_detectability' => 'Residual Detectability',
        //     'residual_rpn' => 'Residual RPN',
        //     'risk_acceptance2' => 'Risk Acceptance',
        //     'mitigation_proposal' => 'Mitigation proposal',
        // ];

        // foreach ($failure_mode_grid as $key => $value) {
        //     if (!empty($request->$key)) {
        //         $currentValue = $request->$key;

        //         // If the current value is an array, convert it to a comma-separated string
        //         if (is_array($currentValue)) {
        //             $currentValue = implode(', ', $currentValue);
        //         }

        //         // Get previous value from the last document
        //         $previousValue = !empty($lastDocument->$key) ? $lastDocument->$key : '';

        //         // Compare the values, if same and no comment, don't save
        //         if ($previousValue != $currentValue || !empty($request->comment)) {
        //             $history = new RootAuditTrial();
        //             $history->root_id = $root->id;
        //             $history->activity_type = $value;
        //             $history->previous = $previousValue; // Store the previous value
        //             $history->current = $currentValue;
        //                   $history->comment = "Not Applicable"; // Add comment if required
        //             $history->user_id = Auth::user()->id;
        //             $history->user_name = Auth::user()->name;
        //             $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //             $history->origin_state = $root->status;
        //             $history->change_to = "Opened";
        //            $history->change_from = "Initiation";
        //             $history->action_name = 'Create';

        //             $history->save();
        //         }
        //     }
        // }

        //     $root_case_grid = [
        //         'Root_Cause_Category' => ' Root Cause Category',
        //         'Root_Cause_Sub_Category' => 'Root Cause Sub Category',
        //         'Probability' => 'Probability',
        //         'Remarks' => 'Remarks',

        //     ];

        //     foreach ($root_case_grid as $key => $value) {
        //         if (!empty($request->$key)) {
        //             $currentValue = $request->$key;

        //             // If the current value is an array, convert it to a comma-separated string
        //             if (is_array($currentValue)) {
        //                 $currentValue = implode(', ', $currentValue);
        //             }

        //             // Get previous value from the last document
        //             $previousValue = !empty($lastDocument->$key) ? $lastDocument->$key : '';

        //             // Compare the values, if same and no comment, don't save
        //             if ($previousValue != $currentValue || !empty($request->comment)) {
        //                 $history = new RootAuditTrial();
        //                 $history->root_id = $root->id;
        //                 $history->activity_type = $value;
        //                 $history->previous = $previousValue; // Store the previous value
        //                 $history->current = $currentValue;
        //                       $history->comment = "Not Applicable"; // Add comment if required
        //                 $history->user_id = Auth::user()->id;
        //                 $history->user_name = Auth::user()->name;
        //                 $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //                 $history->origin_state = $root->status;
        //                 $history->change_to = "Opened";
        //                $history->change_from = "Initiation";
        //                 $history->action_name = 'Create';

        //                 $history->save();
        //             }
        //         }
        //     }


        //    // $lastDocument = RootAuditTrial::where('root_id', $root->id)->orderBy('created_at', 'desc')->first();

        //     $Fishbone_or_ishikawa_diagram = [
        //         'measurement' => 'Measurement',
        //         'materials' => 'Materials ',
        //         'methods' => 'Methods ',
        //         'environment' => 'Environment ',
        //         'manpower' => 'Manpower ',
        //         'machine' => 'Machine ',
        //         'problem_statement' => 'Problem Statement ',
        //     ];

        //     foreach ($Fishbone_or_ishikawa_diagram as $key => $value) {
        //         if (!empty($request->$key)) {
        //             $currentValue = $request->$key;

        //             // If the current value is an array, convert it to a comma-separated string
        //             if (is_array($currentValue)) {
        //                 $currentValue = implode(', ', $currentValue);
        //             }

        //             // Get previous value from the last document
        //             $previousValue = !empty($lastDocument->$key) ? $lastDocument->$key : '';

        //             // Compare the values, if same and no comment, don't save
        //             if ($previousValue != $currentValue || !empty($request->comment)) {
        //                 $history = new RootAuditTrial();
        //                 $history->root_id = $root->id;
        //                 $history->activity_type = $value;
        //                 $history->previous = $previousValue; // Store the previous value
        //                 $history->current = $currentValue;
        //                       $history->comment = "Not Applicable"; // Add comment if required
        //                 $history->user_id = Auth::user()->id;
        //                 $history->user_name = Auth::user()->name;
        //                 $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //                 $history->origin_state = $root->status;
        //                 $history->change_to = "Opened";
        //                $history->change_from = "Initiation";
        //                 $history->action_name = 'Create';

        //                 $history->save();
        //             }
        //         }
        //     }




        //     $why_why_chart  = [
        //         'why_problem_statement' => 'Problem Statement',
        //         'why_1' => ' Why 1',
        //         'why_2' => '  Why 2',
        //         'why_3' => '  Why 3',
        //         'why_4' => '  Why 4',
        //         'why_5' => '  Why 5',
        //         'why_root_cause' => 'Root Cause',
        //     ];
        //     foreach ($why_why_chart as $key => $value) {
        //         if (!empty($request->$key)) {
        //             $currentValue = $request->$key;

        //             // If the current value is an array, convert it to a comma-separated string
        //             if (is_array($currentValue)) {
        //                 $currentValue = implode(', ', $currentValue);
        //             }

        //             // Get previous value from the last document
        //             $previousValue = !empty($lastDocument->$key) ? $lastDocument->$key : '';

        //             // Compare the values, if same and no comment, don't save
        //             if ($previousValue != $currentValue || !empty($request->comment)) {
        //                 $history = new RootAuditTrial();
        //                 $history->root_id = $root->id;
        //                 $history->activity_type = $value;
        //                 $history->previous = $previousValue; // Store the previous value
        //                 $history->current = $currentValue;
        //                       $history->comment = "Not Applicable"; // Add comment if required
        //                 $history->user_id = Auth::user()->id;
        //                 $history->user_name = Auth::user()->name;
        //                 $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //                 $history->origin_state = $root->status;
        //                 $history->change_to = "Opened";
        //                $history->change_from = "Initiation";
        //                 $history->action_name = 'Create';

        //                 $history->save();
        //             }
        //         }
        //     }


        //     $is_is_not_analysis  = [
        //         'what_will_be' => ' What / Will Be',
        //         'what_will_not_be' => 'what / Will Not Be',
        //         'what_rationable' => 'what / Rational',

        //         'where_will_be' => ' Where / Will Be',
        //         'where_will_not_be' => ' Where / Will Not Be',
        //         'where_rationable' => ' Where / Rational',

        //         'when_will_be' => ' When / Will Be',
        //         'when_will_not_be' => 'When / Will Not Be ',
        //         'when_rationable' => 'When / Retional ',

        //         'coverage_will_be' => 'Coverage / Will Be',
        //         'coverage_will_not_be' => 'Coverage / Will Not Be',
        //         'coverage_rationable' => 'Coverage / Retional',

        //         'who_will_be' => 'Who / will Be ',
        //         'who_will_not_be' => 'Who / Will Not Be',
        //         'who_rationable' => ' Who / Retional',
        //     ];

        //     foreach ($is_is_not_analysis as $key => $value) {
        //         if (!empty($request->$key)) {
        //             $currentValue = $request->$key;

        //             // If the current value is an array, convert it to a comma-separated string
        //             if (is_array($currentValue)) {
        //                 $currentValue = implode(', ', $currentValue);
        //             }

        //             // Get previous value from the last document
        //             $previousValue = !empty($lastDocument->$key) ? $lastDocument->$key : '';

        //             // Compare the values, if same and no comment, don't save
        //             if ($previousValue != $currentValue || !empty($request->comment)) {
        //                 $history = new RootAuditTrial();
        //                 $history->root_id = $root->id;
        //                 $history->activity_type = $value;
        //                 $history->previous = $previousValue; // Store the previous value
        //                 $history->current = $currentValue;
        //                       $history->comment = "Not Applicable"; // Add comment if required
        //                 $history->user_id = Auth::user()->id;
        //                 $history->user_name = Auth::user()->name;
        //                 $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //                 $history->origin_state = $root->status;
        //                 $history->change_to = "Opened";
        //                $history->change_from = "Initiation";
        //                 $history->action_name = 'Create';

        //                 $history->save();
        //             }
        //         }
        //     }

        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'Sample Types';
        // $history->previous = "Null";
        // $history->current = $root->Sample_Types;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();


        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'Investigators';
        // $history->previous = "Null";
        // $history->current = $root->investigators;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();

        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'Attachments';
        // $history->previous = "Null";
        // $history->current = empty($root->cft_attchament_new) ? null : $root->cft_attchament_new;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();

        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'Comments';
        // $history->previous = "Null";
        // $history->current = $root->comments;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();

        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'Lab Inv Concl';
        // $history->previous = "Null";
        // $history->current = $root->lab_inv_concl;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();

        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'lab Inv Attach';
        // $history->previous = "Null";
        // $history->current = $root->lab_inv_attach;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();

        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'Qc Head Comments';
        // $history->previous = "Null";
        // $history->current = $root->qc_head_comments;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();

        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'Inv Attach';
        // $history->previous = "Null";
        // $history->current = $root->inv_attach;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();

        // if (!empty($root->due_date)) {
        // $history = new RootAuditTrial();
        // $history->root_id = $root->id;
        // $history->activity_type = 'Due Date';
        // $history->previous = "Null";
        // $history->current = $root->due_date;
        //       $history->comment = "Not Applicable";
        // $history->user_id = Auth::user()->id;
        // $history->user_name = Auth::user()->name;
        // $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        // $history->origin_state = $root->status;
        // $history->change_to =   "Opened";
        // $history->change_from = "Initiator";
        // $history->action_name = 'Create';

        // $history->save();

        // }
        toastr()->success("Record is created Successfully");
        return redirect(url('rcms/qms-dashboard'));
    }




    public function root_update(Request $request, $id)
    {


        if (!$request->short_description) {
            toastr()->error("Short description is required");
            return redirect()->back();
        }
        $lastDocument =  RootCauseAnalysis::find($id);
        $root =  RootCauseAnalysis::find($id);
        $getId = $lastDocument->investigation_team;
        $lastinvestigation_teamIdsArray = explode(',', $getId);
        $lastinvestigation_teamNames = User::whereIn('id', $lastinvestigation_teamIdsArray)->pluck('name')->toArray();
        $lastinvestigation_teamName = implode(', ', $lastinvestigation_teamNames);
        $root->initiator_Group = $request->initiator_Group;
        $root->initiated_through = $request->initiated_through;
        $root->initiated_if_other = ($request->initiated_if_other);
        $root->short_description = $request->short_description;
        $root->due_date =  $request->filled('due_date')  ? $request->due_date : $root->due_date;
        $root->severity_level = $request->severity_level;
        $root->Type = ($request->Type);
        $root->priority_level = ($request->priority_level);
        $root->department = ($request->department);
        // $root->department = implode(',', $request->departments);
        $root->description = ($request->description);
        $root->investigation_summary = ($request->investigation_summary);
        $root->root_cause_description = ($request->root_cause_description);
        $root->cft_comments_new = ($request->cft_comments_new);
        $root->root_cause_Others = $request->root_cause_Others;
        $root->hod_final_comments = $request->hod_final_comments;
        $root->qa_final_comments = $request->qa_final_comments;
        $root->qah_final_comments = $request->qah_final_comments;
        $root->hod_comments = $request->hod_comments;
        $root->initiator_group_code = $request->initiator_group_code;

        $root->investigators = ($request->investigators);
        $root->related_url = ($request->related_url);
        // $root->investigators = implode(',', $request->investigators);
        // $root->root_cause_methodology = implode(',', $request->root_cause_methodology);
        $root->root_cause_methodology = is_array($request->root_cause_methodology) 
        ? implode(',', $request->root_cause_methodology) 
        : $request->root_cause_methodology;
    
        // $root->country = ($request->country);
        $root->assign_to = $request->assign_to;
        $root->Sample_Types = $request->Sample_Types;

        // Root Cause +
        if (!empty($request->Root_Cause_Category)) {
            $root->Root_Cause_Category = serialize($request->Root_Cause_Category);
        }
        if (!empty($request->Root_Cause_Sub_Category)) {
            $root->Root_Cause_Sub_Category = serialize($request->Root_Cause_Sub_Category);
        }
        if (!empty($request->Probability)) {
            $root->Probability = serialize($request->Probability);
        }
        if (!empty($request->Remarks)) {
            $root->Remarks = serialize($request->Remarks);
        }
        if (!empty($request->why_problem_statement)) {
            $root->why_problem_statement = $request->why_problem_statement;
        }
        if (!empty($request->why_1)) {
            $root->why_1 = serialize($request->why_1);
        }
        if (!empty($request->why_2)) {
            $root->why_2 = serialize($request->why_2);
        }
        if (!empty($request->why_3)) {
            $root->why_3 = serialize($request->why_3);
        }
        if (!empty($request->why_4)) {
            $root->why_4 = serialize($request->why_4);
        }
        if (!empty($request->why_5)) {
            $root->why_5 = serialize($request->why_5);
        }
        if (!empty($request->why_root_cause)) {
            $root->why_root_cause = $request->why_root_cause;
        }

        $whyData = [];
        if (!empty($request->why_questions) && !empty($request->why_answers)) {
            foreach ($request->why_questions as $index => $question) {
                $whyData[] = [
                    'question' => $question,
                    'answer' => $request->why_answers[$index] ?? '',
                ];
            }
        }
        $root->why_data = !empty($whyData) ? serialize($whyData) : null;
        // audot trail 

        $oldWhyData = !empty($lastDocument->why_data) ? unserialize($lastDocument->why_data) : [];
$newWhyData = !empty($root->why_data) ? unserialize($root->why_data) : [];

// Convert arrays to readable strings for comparison
$oldWhyText = json_encode($oldWhyData);
$newWhyText = json_encode($newWhyData);

if (
    $lastDocument->why_problem_statement != $root->why_problem_statement ||
    $oldWhyText != $newWhyText ||
    $lastDocument->why_root_cause != $root->why_root_cause ||
    !empty($request->comment)
) {
    $history = new RootAuditTrial();
    $history->root_id = $id;
    $history->activity_type = 'Why-Why Chart';

    $history->previous = json_encode([
        'Problem Statement' => $lastDocument->why_problem_statement,
        'Why Data' => $oldWhyData,
        'Root Cause' => $lastDocument->why_root_cause,
    ], JSON_PRETTY_PRINT);

    $history->current = json_encode([
        'Problem Statement' => $root->why_problem_statement,
        'Why Data' => $newWhyData,
        'Root Cause' => $root->why_root_cause,
    ], JSON_PRETTY_PRINT);

    $history->comment = $request->comment;
    $history->user_id = Auth::user()->id;
    $history->user_name = Auth::user()->name;
    $history->user_role = \Helpers::getRoleName(Auth::user()->role);
    $history->origin_state = $lastDocument->status;
    $history->change_to = "Not Applicable";
    $history->change_from = $lastDocument->status;

    if (is_null($lastDocument->why_problem_statement) && empty($oldWhyData)) {
        $history->action_name = "New";
    } else {
        $history->action_name = "Update";
    }

    $history->save();
}


        // Is/Is Not Analysis (Launch Instruction)
        $root->what_will_be = ($request->what_will_be);
        $root->what_will_not_be = ($request->what_will_not_be);
        $root->what_rationable = ($request->what_rationable);

        $root->where_will_be = ($request->where_will_be);
        $root->where_will_not_be = ($request->where_will_not_be);
        $root->where_rationable = ($request->where_rationable);

        $root->when_will_be = ($request->when_will_be);
        $root->when_will_not_be = ($request->when_will_not_be);
        $root->when_rationable = ($request->when_rationable);

        $root->coverage_will_be = ($request->coverage_will_be);
        $root->coverage_will_not_be = ($request->coverage_will_not_be);
        $root->coverage_rationable = ($request->coverage_rationable);

        $root->who_will_be = ($request->who_will_be);
        $root->who_will_not_be = ($request->who_will_not_be);
        $root->who_rationable = ($request->who_rationable);
        // Audit trail
        // Compare old vs new values
$isIsNotChanged = (
    $lastDocument->what_will_be != $root->what_will_be ||
    $lastDocument->what_will_not_be != $root->what_will_not_be ||
    $lastDocument->what_rationable != $root->what_rationable ||

    $lastDocument->where_will_be != $root->where_will_be ||
    $lastDocument->where_will_not_be != $root->where_will_not_be ||
    $lastDocument->where_rationable != $root->where_rationable ||

    $lastDocument->when_will_be != $root->when_will_be ||
    $lastDocument->when_will_not_be != $root->when_will_not_be ||
    $lastDocument->when_rationable != $root->when_rationable ||

    $lastDocument->coverage_will_be != $root->coverage_will_be ||
    $lastDocument->coverage_will_not_be != $root->coverage_will_not_be ||
    $lastDocument->coverage_rationable != $root->coverage_rationable ||

    $lastDocument->who_will_be != $root->who_will_be ||
    $lastDocument->who_will_not_be != $root->who_will_not_be ||
    $lastDocument->who_rationable != $root->who_rationable
);

if ($isIsNotChanged || !empty($request->comment)) {
    $history = new RootAuditTrial();
    $history->root_id = $id;
    $history->activity_type = 'Is/Is Not Analysis';

    // 🕘 Previous Data
    $history->previous = json_encode([
        'What Will Be' => $lastDocument->what_will_be,
        'What Will Not Be' => $lastDocument->what_will_not_be,
        'What Rationale' => $lastDocument->what_rationable,

        'Where Will Be' => $lastDocument->where_will_be,
        'Where Will Not Be' => $lastDocument->where_will_not_be,
        'Where Rationale' => $lastDocument->where_rationable,

        'When Will Be' => $lastDocument->when_will_be,
        'When Will Not Be' => $lastDocument->when_will_not_be,
        'When Rationale' => $lastDocument->when_rationable,

        'Why (Coverage) Will Be' => $lastDocument->coverage_will_be,
        'Why (Coverage) Will Not Be' => $lastDocument->coverage_will_not_be,
        'Why (Coverage) Rationale' => $lastDocument->coverage_rationable,

        'Who Will Be' => $lastDocument->who_will_be,
        'Who Will Not Be' => $lastDocument->who_will_not_be,
        'Who Rationale' => $lastDocument->who_rationable,
    ], JSON_PRETTY_PRINT);

    // 🕒 Current Data
    $history->current = json_encode([
        'What Will Be' => $root->what_will_be,
        'What Will Not Be' => $root->what_will_not_be,
        'What Rationale' => $root->what_rationable,

        'Where Will Be' => $root->where_will_be,
        'Where Will Not Be' => $root->where_will_not_be,
        'Where Rationale' => $root->where_rationable,

        'When Will Be' => $root->when_will_be,
        'When Will Not Be' => $root->when_will_not_be,
        'When Rationale' => $root->when_rationable,

        'Why (Coverage) Will Be' => $root->coverage_will_be,
        'Why (Coverage) Will Not Be' => $root->coverage_will_not_be,
        'Why (Coverage) Rationale' => $root->coverage_rationable,

        'Who Will Be' => $root->who_will_be,
        'Who Will Not Be' => $root->who_will_not_be,
        'Who Rationale' => $root->who_rationable,
    ], JSON_PRETTY_PRINT);

    $history->comment = $request->comment ?? '';
    $history->user_id = Auth::user()->id;
    $history->user_name = Auth::user()->name;
    $history->user_role = \Helpers::getRoleName(Auth::user()->role);
    $history->origin_state = $lastDocument->status;
    $history->change_to = 'Not Applicable';
    $history->change_from = $lastDocument->status;
    $history->action_name = is_null($lastDocument->what_will_be) ? 'New' : 'Update';
    $history->save();
}

        //observation changes
        $root->objective = $request->objective;
        $root->scope = $request->scope;
        $root->problem_statement_rca = $request->problem_statement_rca;
        $root->requirement = $request->requirement;
        $root->immediate_action = $request->immediate_action;
        $root->investigation_team = is_array($request->investigation_team) 
            ? implode(',', $request->investigation_team) 
            : $request->investigation_team;

        // $root->investigation_team = implode(',', $request->investigation_team);
        $investigation_teamIdsArray = explode(',', $root->investigation_team);
        $investigation_teamNames = User::whereIn('id', $investigation_teamIdsArray)->pluck('name')->toArray();
        $investigation_teamNamesString = implode(', ', $investigation_teamNames);
        $root->investigation_tool = $request->investigation_tool;
        $root->root_cause = $request->root_cause;

        $root->impact_risk_assessment = $request->impact_risk_assessment;
        $root->capa = $request->capa;
        // $root->root_cause_description_rca = $request->root_cause_description_rca;
        $root->investigation_summary_rca = $request->investigation_summary_rca;

        $root->qa_reviewer = $request->qa_reviewer;

        // if (!empty($request->root_cause_initial_attachment_rca)) {
        //     $files = [];
        //     if ($request->hasfile('root_cause_initial_attachment_rca')) {
        //         foreach ($request->file('root_cause_initial_attachment_rca') as $file) {
        //             $name = $request->name . 'investigation_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
        //             $file->move('upload/', $name);
        //             $files[] = $name;
        //         }
        //     }
        //     $root->root_cause_initial_attachment_rca = json_encode($files);
        // }

         if (!empty($request->root_cause_initial_attachment_rca) || !empty($request->deleted_root_cause_initial_attachment_rca)) {
            $existingFiles = json_decode($root->root_cause_initial_attachment_rca, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_root_cause_initial_attachment_rca)) {
                $filesToDelete = explode(',', $request->deleted_root_cause_initial_attachment_rca);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('root_cause_initial_attachment_rca')) {
                foreach ($request->file('root_cause_initial_attachment_rca') as $file) {
                  $name = $request->name . 'investigation_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $root->root_cause_initial_attachment_rca = json_encode($allFiles);
        }

        
        if (!empty($request->root_cause_initial_attachment) || !empty($request->deleted_root_cause_initial_attachment)) {
            $existingFiles = json_decode($root->root_cause_initial_attachment, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_root_cause_initial_attachment)) {
                $filesToDelete = explode(',', $request->deleted_root_cause_initial_attachment);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('root_cause_initial_attachment')) {
                foreach ($request->file('root_cause_initial_attachment') as $file) {
                  //  $name = $request->name . 'root_cause_initial_attachment' . uniqid() . '.' . $file->getClientOriginalExtension();
                   $name = $request->name . 'root_cause_initial_attachment' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $root->root_cause_initial_attachment = json_encode($allFiles);
        }


          if (!empty($request->hod_attachments) || !empty($request->deleted_hod_attachments)) {
            $existingFiles = json_decode($root->hod_attachments, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_hod_attachments)) {
                $filesToDelete = explode(',', $request->deleted_hod_attachments);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('hod_attachments')) {
                foreach ($request->file('hod_attachments') as $file) {
                  //  $name = $request->name . 'hod_attachments' . uniqid() . '.' . $file->getClientOriginalExtension();
                   $name = $request->name . 'hod_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $root->hod_attachments = json_encode($allFiles);
        }


        if (!empty($request->cft_attchament_new) || !empty($request->deleted_cft_attchament_new)) {
            $existingFiles = json_decode($root->cft_attchament_new, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_cft_attchament_new)) {
                $filesToDelete = explode(',', $request->deleted_cft_attchament_new);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('cft_attchament_new')) {
                foreach ($request->file('cft_attchament_new') as $file) {
                  //  $name = $request->name . 'cft_attchament_new' . uniqid() . '.' . $file->getClientOriginalExtension();
                   $name = $request->name . 'cft_attchament_new' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $root->cft_attchament_new = json_encode($allFiles);
        }



          if (!empty($request->hod_final_attachments) || !empty($request->deleted_hod_final_attachments)) {
            $existingFiles = json_decode($root->hod_final_attachments, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_hod_final_attachments)) {
                $filesToDelete = explode(',', $request->deleted_hod_final_attachments);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('hod_final_attachments')) {
                foreach ($request->file('hod_final_attachments') as $file) {
                  //  $name = $request->name . 'hod_final_attachments' . uniqid() . '.' . $file->getClientOriginalExtension();
                   $name = $request->name . 'hod_final_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $root->hod_final_attachments = json_encode($allFiles);
        }


         if (!empty($request->qa_final_attachments) || !empty($request->deleted_qa_final_attachments)) {
            $existingFiles = json_decode($root->qa_final_attachments, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_qa_final_attachments)) {
                $filesToDelete = explode(',', $request->deleted_qa_final_attachments);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('qa_final_attachments')) {
                foreach ($request->file('qa_final_attachments') as $file) {
                  //  $name = $request->name . 'qa_final_attachments' . uniqid() . '.' . $file->getClientOriginalExtension();
                   $name = $request->name . 'qa_final_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $root->qa_final_attachments = json_encode($allFiles);
        }


        
         if (!empty($request->qah_final_attachments) || !empty($request->deleted_qah_final_attachments)) {
            $existingFiles = json_decode($root->qah_final_attachments, true) ?? [];

            // Handle deleted files
            if (!empty($request->deleted_qah_final_attachments)) {
                $filesToDelete = explode(',', $request->deleted_qah_final_attachments);
                $existingFiles = array_filter($existingFiles, function($file) use ($filesToDelete) {
                    return !in_array($file, $filesToDelete);
                });
            }

            // Handle new files
            $newFiles = [];
            if ($request->hasFile('qah_final_attachments')) {
                foreach ($request->file('qah_final_attachments') as $file) {
                  //  $name = $request->name . 'qah_final_attachments' . uniqid() . '.' . $file->getClientOriginalExtension();
                   $name = $request->name . 'qah_final_attachments' . date('d-m-Y_H-i-s') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                    $file->move(public_path('upload/'), $name);
                    $newFiles[] = $name;
                }
            }

            // Merge existing and new files
            $allFiles = array_merge($existingFiles, $newFiles);
            $root->qah_final_attachments = json_encode($allFiles);
        }



        // if (!empty($request->root_cause_initial_attachment)) {
        //     $files = [];
        //     if ($request->hasfile('root_cause_initial_attachment')) {
        //         foreach ($request->file('root_cause_initial_attachment') as $file) {
        //             $name = $request->name . 'initial_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
        //             $file->move('upload/', $name);
        //             $files[] = $name;
        //         }
        //     }
        //     $root->root_cause_initial_attachment = json_encode($files);
        // }
        if (!empty($request->investigation_attachment)) {
            $files = [];
            if ($request->hasfile('investigation_attachment')) {
                foreach ($request->file('investigation_attachment') as $file) {
                    $name = $request->name . 'other_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
                    $file->move('upload/', $name);
                    $files[] = $name;
                }
            }
            $root->investigation_attachment = json_encode($files);
        }

        // if (!empty($request->cft_attchament_new)) {
        //     $files = [];
        //     if ($request->hasfile('cft_attchament_new')) {
        //         foreach ($request->file('cft_attchament_new') as $file) {
        //             $name = $request->name . 'initial_qa_cqa_review_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
        //             $file->move('upload/', $name);
        //             $files[] = $name;
        //         }
        //     }
        //     $root->cft_attchament_new = json_encode($files);
        // }
        // if (!empty($request->qah_final_attachments)) {
        //     $files = [];
        //     if ($request->hasfile('qah_final_attachments')) {
        //         foreach ($request->file('qah_final_attachments') as $file) {
        //             $name = $request->name . 'qah_cqah__designee_final_approval_attachments' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
        //             $file->move('upload/', $name);
        //             $files[] = $name;
        //         }
        //     }
        //     $root->qah_final_attachments = json_encode($files);
        // }
        // if (!empty($request->hod_attachments)) {
        //     $files = [];
        //     if ($request->hasfile('hod_attachments')) {
        //         foreach ($request->file('hod_attachments') as $file) {
        //             $name = $request->name . 'hod_review_attachments' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
        //             $file->move('upload/', $name);
        //             $files[] = $name;
        //         }
        //     }
        //     $root->hod_attachments = json_encode($files);
        // }
        // if (!empty($request->hod_final_attachments)) {
        //     $files = [];
        //     if ($request->hasfile('hod_final_attachments')) {
        //         foreach ($request->file('hod_final_attachments') as $file) {
        //             $name = $request->name . 'hod_final_review_attachments' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
        //             $file->move('upload/', $name);
        //             $files[] = $name;
        //         }
        //     }
        //     $root->hod_final_attachments = json_encode($files);
        // }
        // if (!empty($request->qa_final_attachments)) {
        //     $files = [];
        //     if ($request->hasfile('qa_final_attachments')) {
        //         foreach ($request->file('qa_final_attachments') as $file) {
        //             $name = $request->name . 'qa_cqa_final_review_attachment' . rand(1, 100) . '.' . $file->getClientOriginalExtension();
        //             $file->move('upload/', $name);
        //             $files[] = $name;
        //         }
        //     }
        //     $root->qa_final_attachments = json_encode($files);
        // }


        // $root->investigators = json_encode($request->investigators);
        // $root->submitted_by = $request->submitted_by;

        $root->comments = $request->comments;
        $root->lab_inv_concl = $request->lab_inv_concl;
        //Failure Mode and Effect Analysis+

        if (!empty($request->risk_factor)) {
            $root->risk_factor = serialize($request->risk_factor);
        }
        if (!empty($request->risk_element)) {
            $root->risk_element = serialize($request->risk_element);
        }
        if (!empty($request->problem_cause)) {
            $root->problem_cause = serialize($request->problem_cause);
        }
        if (!empty($request->existing_risk_control)) {
            $root->existing_risk_control = serialize($request->existing_risk_control);
        }
        if (!empty($request->initial_severity)) {
            $root->initial_severity = serialize($request->initial_severity);
        }
        if (!empty($request->initial_detectability)) {
            $root->initial_detectability = serialize($request->initial_detectability);
        }
        if (!empty($request->initial_probability)) {
            $root->initial_probability = serialize($request->initial_probability);
        }
        if (!empty($request->initial_rpn)) {
            $root->initial_rpn = serialize($request->initial_rpn);
        }
        
        if (!empty($request->risk_control_measure)) {
            $root->risk_control_measure = serialize($request->risk_control_measure);
        }
        if (!empty($request->residual_severity)) {
            $root->residual_severity = serialize($request->residual_severity);
        }
        if (!empty($request->residual_probability)) {
            $root->residual_probability = serialize($request->residual_probability);
        }
        if (!empty($request->residual_detectability)) {
            $root->residual_detectability = serialize($request->residual_detectability);
        }
        if (!empty($request->residual_rpn)) {
            $root->residual_rpn = serialize($request->residual_rpn);
        }
        if (!empty($request->risk_acceptance)) {
            $root->risk_acceptance = serialize($request->risk_acceptance);
        }
        if (!empty($request->risk_acceptance2)) {
            $root->risk_acceptance2 = serialize($request->risk_acceptance2);
        }
        if (!empty($request->mitigation_proposal)) {
            $root->mitigation_proposal = serialize($request->mitigation_proposal);
        }
        // audit trial grdi 
       $previousFMEA = [
            'risk_factor' => !is_null($lastDocument->risk_factor) ? unserialize($lastDocument->risk_factor) : [],
            'risk_element' => !is_null($lastDocument->risk_element) ? unserialize($lastDocument->risk_element) : [],
            'problem_cause' => !is_null($lastDocument->problem_cause) ? unserialize($lastDocument->problem_cause) : [],
            'existing_risk_control' => !is_null($lastDocument->existing_risk_control) ? unserialize($lastDocument->existing_risk_control) : [],
            'initial_severity' => !is_null($lastDocument->initial_severity) ? unserialize($lastDocument->initial_severity) : [],
            'initial_probability' => !is_null($lastDocument->initial_probability) ? unserialize($lastDocument->initial_probability) : [],
            'initial_detectability' => !is_null($lastDocument->initial_detectability) ? unserialize($lastDocument->initial_detectability) : [],
            'initial_rpn' => !is_null($lastDocument->initial_rpn) ? unserialize($lastDocument->initial_rpn) : [],
            'risk_control_measure' => !is_null($lastDocument->risk_control_measure) ? unserialize($lastDocument->risk_control_measure) : [],
            'residual_severity' => !is_null($lastDocument->residual_severity) ? unserialize($lastDocument->residual_severity) : [],
            'residual_probability' => !is_null($lastDocument->residual_probability) ? unserialize($lastDocument->residual_probability) : [],
            'residual_detectability' => !is_null($lastDocument->residual_detectability) ? unserialize($lastDocument->residual_detectability) : [],
            'residual_rpn' => !is_null($lastDocument->residual_rpn) ? unserialize($lastDocument->residual_rpn) : [],
            'risk_acceptance' => !is_null($lastDocument->risk_acceptance) ? unserialize($lastDocument->risk_acceptance) : [],
            'risk_acceptance2' => !is_null($lastDocument->risk_acceptance2) ? unserialize($lastDocument->risk_acceptance2) : [],
            'mitigation_proposal' => !is_null($lastDocument->mitigation_proposal) ? unserialize($lastDocument->mitigation_proposal) : [],
        ];

        $fieldNames = [
            'risk_factor' => 'Activity',
            'risk_element' => 'Possible Risk/Failure',
            'problem_cause' => 'Consequences of Risk',
            'existing_risk_control' => 'Existing Risk Control',
            'initial_severity' => 'Initial Severity (S)',
            'initial_probability' => 'Initial Probability (P)',
            'initial_detectability' => 'Initial Detection (D)',
            'initial_rpn' => 'Initial RPN',
            'risk_control_measure' => 'Risk Control Measure',
            'residual_severity' => 'Residual Severity (S)',
            'residual_probability' => 'Residual Probability (P)',
            'residual_detectability' => 'Residual Detection (D)',
            'residual_rpn' => 'Residual RPN',
            'risk_acceptance' => 'Risk Acceptance (Auto)',
            'risk_acceptance2' => 'Risk Acceptance (Y/N)',
            'mitigation_proposal' => 'Mitigation Proposal',
        ];

        if (is_array($request->risk_factor) && !empty($request->risk_factor)) {
            foreach ($request->risk_factor as $index => $value) {
                $previousValues = [];
                foreach ($fieldNames as $key => $label) {
                    $previousValues[$key] = isset($previousFMEA[$key][$index]) ? $previousFMEA[$key][$index] : null;
                }

                $currentValues = [];
                foreach ($fieldNames as $key => $label) {
                    $currentValues[$key] = isset($request[$key][$index]) ? $request[$key][$index] : null;
                }

                foreach ($fieldNames as $key => $label) {
                    $previousValue = $previousValues[$key] ?? null;
                    $currentValue = $currentValues[$key] ?? null;

                    if ($previousValue != $currentValue) {
                        $audit = new RootAuditTrial();
                        $audit->root_id = $id;
                        $audit->activity_type = $label . ' (' . ($index + 1) . ')';
                        $audit->previous = $previousValue;
                        $audit->current = $currentValue;
                        $audit->comment = 'NA';
                        $audit->user_id = Auth::user()->id;
                        $audit->user_name = Auth::user()->name;
                        $audit->user_role = \Helpers::getRoleName(Auth::user()->role);
                        $audit->origin_state = $lastDocument->status;
                        $audit->change_to = "Not Applicable";
                        $audit->change_from = $lastDocument->status;
                        $audit->action_name = empty($previousValue) ? "New" : "Update";
                        $audit->save();
                    }
                }
            }
        }

        // Fishbone or Ishikawa Diagram +  (Launch Instruction)

        if (!empty($request->measurement)) {
            $root->measurement = serialize($request->measurement);
        }
        if (!empty($request->materials)) {
            $root->materials = serialize($request->materials);
        }
        if (!empty($request->methods)) {
            $root->methods = serialize($request->methods);
        }
        if (!empty($request->environment)) {
            $root->environment = serialize($request->environment);
        }
        if (!empty($request->manpower)) {
            $root->manpower = serialize($request->manpower);
        }
        if (!empty($request->machine)) {
            $root->machine = serialize($request->machine);
        }
        if (!empty($request->problem_statement)) {
            $root->problem_statement = $request->problem_statement;
        }

        // audit trial 
        
$previousFishbone = [
    'measurement' => !is_null($lastDocument->measurement) ? unserialize($lastDocument->measurement) : [],
    'materials' => !is_null($lastDocument->materials) ? unserialize($lastDocument->materials) : [],
    'methods' => !is_null($lastDocument->methods) ? unserialize($lastDocument->methods) : [],
    'environment' => !is_null($lastDocument->environment) ? unserialize($lastDocument->environment) : [],
    'manpower' => !is_null($lastDocument->manpower) ? unserialize($lastDocument->manpower) : [],
    'machine' => !is_null($lastDocument->machine) ? unserialize($lastDocument->machine) : [],
    'problem_statement' => $lastDocument->problem_statement ?? null,
];

$fieldNames = [
    'measurement' => 'Measurement',
    'materials' => 'Materials',
    'methods' => 'Methods',
    'environment' => 'Environment',
    'manpower' => 'Manpower',
    'machine' => 'Machine',
    'problem_statement' => 'Problem Statement',
];

// Loop through each Fishbone row (based on "measurement")
if (is_array($request->measurement) && !empty($request->measurement)) {
    foreach ($request->measurement as $index => $value) {

        // Get old (previous) row data
        $previousValues = [];
        foreach ($fieldNames as $key => $label) {
            $previousValues[$key] = isset($previousFishbone[$key][$index]) ? $previousFishbone[$key][$index] : null;
        }

        // Get current (new) row data
        $currentValues = [];
        foreach ($fieldNames as $key => $label) {
            // Handle problem_statement separately (not array)
            if ($key === 'problem_statement') {
                $currentValues[$key] = $request->problem_statement ?? null;
            } else {
                $currentValues[$key] = isset($request[$key][$index]) ? $request[$key][$index] : null;
            }
        }

        // Compare each field for this row
        foreach ($fieldNames as $key => $label) {
            $previousValue = $previousValues[$key] ?? null;
            $currentValue = $currentValues[$key] ?? null;

            if ($previousValue != $currentValue && !empty($currentValue)) {
                $existingAudit = RootAuditTrial::where('root_id', $id)
                    ->where('activity_type', $label . ' (' . ($index + 1) . ')')
                    ->where('previous', $previousValue)
                    ->where('current', $currentValue)
                    ->exists();

                if (!$existingAudit) {
                    $audit = new RootAuditTrial();
                    $audit->root_id = $id;
                    $audit->activity_type = $label . ' (' . ($index + 1) . ')';
                    $audit->previous = $previousValue;
                    $audit->current = $currentValue;
                    $audit->comment = 'NA';
                    $audit->user_id = Auth::user()->id;
                    $audit->user_name = Auth::user()->name;
                    $audit->user_role = \Helpers::getRoleName(Auth::user()->role);
                    $audit->origin_state = $lastDocument->status;
                    $audit->change_to = "Not Applicable";
                    $audit->change_from = $lastDocument->status;
                    $audit->action_name = "Update";
                    $audit->save();
                }
            }
        }
    }
}
        // Inference

        if (!empty($request->inference_type)) {
            $root->inference_type = serialize($request->inference_type);
        }
        if (!empty($request->inference_remarks)) {
            $root->inference_remarks = serialize($request->inference_remarks);
        }
        // audit triail 
        $previousInference = [
    'inference_type' => !is_null($lastDocument->inference_type) ? unserialize($lastDocument->inference_type) : [],
    'inference_remarks' => !is_null($lastDocument->inference_remarks) ? unserialize($lastDocument->inference_remarks) : [],
];

$fieldNames = [
    'inference_type' => 'Inference Type',
    'inference_remarks' => 'Inference Remarks',
];

// Loop through each Inference row
if (is_array($request->inference_type) && !empty($request->inference_type)) {
    foreach ($request->inference_type as $index => $typeValue) {

        // Get previous values
        $previousValues = [];
        foreach ($fieldNames as $key => $label) {
            $previousValues[$key] = isset($previousInference[$key][$index]) ? $previousInference[$key][$index] : null;
        }

        // Get new/current values
        $currentValues = [];
        foreach ($fieldNames as $key => $label) {
            $currentValues[$key] = isset($request[$key][$index]) ? $request[$key][$index] : null;
        }

        // Compare old vs new values
        foreach ($fieldNames as $key => $label) {
            $previousValue = $previousValues[$key] ?? null;
            $currentValue = $currentValues[$key] ?? null;

            if ($previousValue != $currentValue && !empty($currentValue)) {
                // Avoid duplicate entries
                $existingAudit = RootAuditTrial::where('root_id', $id)
                    ->where('activity_type', $label . ' (' . ($index + 1) . ')')
                    ->where('previous', $previousValue)
                    ->where('current', $currentValue)
                    ->exists();

                if (!$existingAudit) {
                    $audit = new RootAuditTrial();
                    $audit->root_id = $id;
                    $audit->activity_type = $label . ' (' . ($index + 1) . ')';
                    $audit->previous = $previousValue;
                    $audit->current = $currentValue;
                    $audit->comment = 'NA';
                    $audit->user_id = Auth::user()->id;
                    $audit->user_name = Auth::user()->name;
                    $audit->user_role = \Helpers::getRoleName(Auth::user()->role);
                    $audit->origin_state = $lastDocument->status;
                    $audit->change_to = "Not Applicable";
                    $audit->change_from = $lastDocument->status;
                    $audit->action_name = "Update";
                    $audit->save();
                }
            }
        }
    }
}



        $root->update();





        // if ($lastDocument->initiator_Group != $root->initiator_Group || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Initiator Department';
        //     $history->previous = Helpers::getFullDepartmentName ($lastDocument->initiator_Group);
        //     $history->current = Helpers::getFullDepartmentName($root->initiator_Group);
        //     $history->comment = $request->comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     if (is_null($lastDocument->initiator_Group) || $lastDocument->initiator_Group === '') {
        //         $history->action_name = "New";
        //     } else {
        //         $history->action_name = "Update";
        //     }
        //     $history->save();
        // }

        if ($lastDocument->initiator_group_code != $root->initiator_group_code || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Initiator Department Code';
            $history->previous =  $lastDocument->initiator_group_code;
            $history->current = $root->initiator_group_code;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->initiator_group_code) || $lastDocument->initiator_group_code === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->short_description != $root->short_description || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Short Description';
            $history->previous = $lastDocument->short_description;
            $history->current = $root->short_description;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->short_description) || $lastDocument->short_description === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        // if ($lastDocument->severity_level != $root->severity_level || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Severity Level';
        //     $history->previous =  $lastDocument->severity_level;
        //     $history->current = $root->severity_level;
        //     $history->comment = $request->comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     if (is_null($lastDocument->severity_level) || $lastDocument->severity_level === '') {
        //         $history->action_name = "New";
        //     } else {
        //         $history->action_name = "Update";
        //     }
        //     $history->save();
        // }

        if ($lastDocument->assign_to != $root->assign_to || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Name of Responsible department Head';
            $history->previous = Helpers::getInitiatorName($root->assign_to);
            $history->current = Helpers::getInitiatorName($root->assign_to);
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->assign_to) || $lastDocument->assign_to === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->qa_reviewer != $root->qa_reviewer || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'QA Reviewer';
            $history->previous = Helpers::getInitiatorName($lastDocument->qa_reviewer);
            $history->current = Helpers::getInitiatorName($root->qa_reviewer);
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->qa_reviewer) || $lastDocument->qa_reviewer === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->due_date != $root->due_date || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Due Date';
            $history->previous = Helpers::getdateFormat($lastDocument->due_date);
            $history->current = Helpers::getdateFormat($root->due_date);
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->due_date) || $lastDocument->due_date === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->initiated_through != $root->initiated_through || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Initiated Through';
            $history->previous = $lastDocument->initiated_through;
            $history->current = $root->initiated_through;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->initiated_through) || $lastDocument->initiated_through === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->initiated_if_other != $root->initiated_if_other || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Others';
            $history->previous = $lastDocument->initiated_if_other;
            $history->current = $root->initiated_if_other;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->initiated_if_other) || $lastDocument->initiated_if_other === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        // if ($lastDocument->Type != $root->Type || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Type';
        //     $history->previous = $lastDocument->Type;
        //     $history->current = $root->Type;
        //     $history->comment = $request->comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     if (is_null($lastDocument->Type) || $lastDocument->Type === '') {
        //         $history->action_name = "New";
        //     } else {
        //         $history->action_name = "Update";
        //     }
        //     $history->save();
        // }
        if ($lastDocument->department != $root->department || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Responsible Department';
            $history->previous = $lastDocument->department;
            $history->current = $root->department;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->department) || $lastDocument->department === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        //---------------------------------------------------------------------------

        if ($lastDocument->description != $root->description || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Description';
            $history->previous = $lastDocument->description;
            $history->current = $root->description;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->description) || $lastDocument->description === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->comments != $root->comments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Comments';
            $history->previous = $lastDocument->comments;
            $history->current = $root->comments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->comments) || $lastDocument->comments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }
        if ($lastDocument->root_cause_Others != $root->root_cause_Others || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Others';
            $history->previous = $lastDocument->root_cause_Others;
            $history->current = $root->root_cause_Others;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->root_cause_Others) || $lastDocument->root_cause_Others === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->root_cause_initial_attachment != $root->root_cause_initial_attachment || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Initial Attachment';
            $history->previous = $lastDocument->root_cause_initial_attachment;
            $history->current = $root->root_cause_initial_attachment;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->root_cause_initial_attachment) || $lastDocument->root_cause_initial_attachment === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }
        if ($lastDocument->investigation_attachment != $root->investigation_attachment || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Other Attachment';
            $history->previous = $lastDocument->investigation_attachment;
            $history->current = $root->investigation_attachment;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->investigation_attachment) || $lastDocument->investigation_attachment === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->related_url != $root->related_url || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Related URL';
            $history->previous = $lastDocument->related_url;
            $history->current = $root->related_url;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->related_url) || $lastDocument->related_url === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->objective != $root->objective || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Objective';
            $history->previous = $lastDocument->objective;
            $history->current = $root->objective;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->objective) || $lastDocument->objective === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->scope != $root->scope || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Scope';
            $history->previous = $lastDocument->scope;
            $history->current = $root->scope;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->scope) || $lastDocument->scope === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->problem_statement_rca != $root->problem_statement_rca || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Problem Statement';
            $history->previous = $lastDocument->problem_statement_rca;
            $history->current = $root->problem_statement_rca;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->problem_statement_rca) || $lastDocument->problem_statement_rca === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->requirement != $root->requirement || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Background';
            $history->previous = $lastDocument->requirement;
            $history->current = $root->requirement;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->requirement) || $lastDocument->requirement === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->immediate_action != $root->immediate_action || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Immediate Action';
            $history->previous = $lastDocument->immediate_action;
            $history->current = $root->immediate_action;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->immediate_action) || $lastDocument->immediate_action === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->investigation_team != $root->investigation_team || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Investigation Team';
            $history->previous = $lastinvestigation_teamName;
            $history->current = $investigation_teamNamesString;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->investigation_team) || $lastDocument->investigation_team === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->root_cause_methodology != $root->root_cause_methodology || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Root Cause Methodology';
            $history->previous = $lastDocument->root_cause_methodology;
            $history->current = $root->root_cause_methodology;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->root_cause_methodology) || $lastDocument->root_cause_methodology === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->cft_comments_new != $root->cft_comments_new || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Initial QA/CQA Review Comments';
            $history->previous = $lastDocument->cft_comments_new;
            $history->current = $root->cft_comments_new;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->cft_comments_new) || $lastDocument->cft_comments_new === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->cft_attchament_new != $root->cft_attchament_new || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Initial QA/CQA Review Attachment';
            $history->previous = $lastDocument->cft_attchament_new;
            $history->current = $root->cft_attchament_new;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->cft_attchament_new) || $lastDocument->cft_attchament_new === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }


        if ($lastDocument->root_cause != $root->root_cause || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Root Cause';
            $history->previous = $lastDocument->root_cause;
            $history->current = $root->root_cause;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->root_cause) || $lastDocument->root_cause === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->impact_risk_assessment != $root->impact_risk_assessment || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Impact / Risk Assessment';
            $history->previous = $lastDocument->impact_risk_assessment;
            $history->current = $root->impact_risk_assessment;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->impact_risk_assessment) || $lastDocument->impact_risk_assessment === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->capa != $root->capa || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'CAPA';
            $history->previous = $lastDocument->capa;
            $history->current = $root->capa;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->capa) || $lastDocument->capa === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        // if ($lastDocument->root_cause_description_rca != $root->root_cause_description_rca || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Root Cause Description';
        //     $history->previous = $lastDocument->root_cause_description_rca;
        //     $history->current = $root->root_cause_description_rca;
        //     $history->comment = $request->comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     if (is_null($lastDocument->root_cause_description_rca) || $lastDocument->root_cause_description_rca === '') {
        //         $history->action_name = "New";
        //     } else {
        //         $history->action_name = "Update";
        //     }
        //     $history->save();
        // }

        if ($lastDocument->investigation_summary_rca != $root->investigation_summary_rca || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Investigation Summary';
            $history->previous = $lastDocument->investigation_summary_rca;
            $history->current = $root->investigation_summary_rca;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->investigation_summary_rca) || $lastDocument->investigation_summary_rca === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->root_cause_initial_attachment_rca != $root->root_cause_initial_attachment_rca || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Investigation Attachment';
            $history->previous = $lastDocument->root_cause_initial_attachment_rca;
            $history->current = $root->root_cause_initial_attachment_rca;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->root_cause_initial_attachment_rca) || $lastDocument->root_cause_initial_attachment_rca === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        // if ($lastDocument->root_cause_description != $root->root_cause_description|| !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Root Cause Description';
        //     $history->previous = $lastDocument->root_cause_description;
        //     $history->current = $root->root_cause_description;
        //     $history->comment = $request->comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //         if (is_null($lastDocument->root_cause_description) || $lastDocument->root_cause_description === '') {
        //             $history->action_name = "New";
        //         } else {
        //             $history->action_name = "Update";
        //         }
        //     $history->save();
        // }

        // if ($lastDocument->investigation_summary != $root->investigation_summary|| !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Investigation Summary';
        //     $history->previous = $lastDocument->investigation_summary;
        //     $history->current = $root->investigation_summary;
        //     $history->comment = $request->comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //         if (is_null($lastDocument->investigation_summary) || $lastDocument->investigation_summary === '') {
        //             $history->action_name = "New";
        //         } else {
        //             $history->action_name = "Update";
        //         }
        //     $history->save();
        // }

        // if ($lastDocument->cft_attchament_new != $root->cft_attchament_new|| !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Final Attachment';
        //     $history->previous = $lastDocument->cft_attchament_new;
        //     $history->current = $root->cft_attchament_new;
        //     $history->comment = $request->comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //         if (is_null($lastDocument->cft_attchament_new) || $lastDocument->cft_attchament_new === '') {
        //             $history->action_name = "New";
        //         } else {
        //             $history->action_name = "Update";
        //         }
        //     $history->save();
        // }

        if ($lastDocument->investigation_tool != $root->investigation_tool || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Investigation Tool';
            $history->previous = $lastDocument->investigation_tool;
            $history->current = $root->investigation_tool;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->investigation_tool) || $lastDocument->investigation_tool === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }


        if ($lastDocument->hod_final_comments != $root->hod_final_comments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'HOD Final Review Comments';
            $history->previous = $lastDocument->hod_final_comments;
            $history->current = $root->hod_final_comments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->hod_final_comments) || $lastDocument->hod_final_comments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->hod_final_attachments != $root->hod_final_attachments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'HOD Final Review Attachment';
            $history->previous = $lastDocument->hod_final_attachments;
            $history->current = $root->hod_final_attachments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->hod_final_attachments) || $lastDocument->hod_final_attachments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->qa_final_comments != $root->qa_final_comments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'QA/CQA Final Review Comments';
            $history->previous = $lastDocument->qa_final_comments;
            $history->current = $root->qa_final_comments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->qa_final_comments) || $lastDocument->qa_final_comments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->qa_final_attachments != $root->qa_final_attachments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'QA/CQA Final Review Attachment';
            $history->previous = $lastDocument->qa_final_attachments;
            $history->current = $root->qa_final_attachments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->qa_final_attachments) || $lastDocument->qa_final_attachments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }

        if ($lastDocument->qah_final_comments != $root->qah_final_comments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'QAH/CQAH/designee Final Approval Comments';
            $history->previous = $lastDocument->qah_final_comments;
            $history->current = $root->qah_final_comments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->qah_final_comments) || $lastDocument->qah_final_comments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }
        if ($lastDocument->hod_comments != $root->hod_comments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'HOD Review Comment ';
            $history->previous = $lastDocument->hod_comments;
            $history->current = $root->hod_comments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->hod_comments) || $lastDocument->hod_comments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }
        if ($lastDocument->qah_final_attachments != $root->qah_final_attachments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'QAH/CQAH/designee Final Approval Attachments';
            $history->previous = $lastDocument->qah_final_attachments;
            $history->current = $root->qah_final_attachments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->qah_final_attachments) || $lastDocument->qah_final_attachments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }
        if ($lastDocument->hod_attachments != $root->hod_attachments || !empty($request->comment)) {

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'HOD Review Attachments';
            $history->previous = $lastDocument->hod_attachments;
            $history->current = $root->hod_attachments;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Not Applicable";
            $history->change_from = $lastDocument->status;
            if (is_null($lastDocument->hod_attachments) || $lastDocument->hod_attachments === '') {
                $history->action_name = "New";
            } else {
                $history->action_name = "Update";
            }
            $history->save();
        }
        // $lastDocument = RootAuditTrial::where('root_id', $root->id)->orderBy('created_at', 'desc')->first();

        // $Fishbone_or_ishikawa_diagram = [
        //     'measurement' => 'Measurement ',
        //     'materials' => 'Materials ',
        //     'methods' => 'Methods ',
        //     'environment' => 'Environment ',
        //     'manpower' => 'Manpower ',
        //     'machine' => 'Machine',
        //     'problem_statement' => 'Problem Statement ',
        // ];

        // foreach ($Fishbone_or_ishikawa_diagram as $key => $value) {
        //     // Get the current value from the request
        //     $currentValue = !empty($request->$key) ? (is_array($request->$key) ? implode(', ', $request->$key) : $request->$key) : '';

        //     // Get the previous value from the last document
        //     if ($lastDocument) {
        //         $previousValue = !empty($lastDocument->$key) ? (is_array($lastDocument->$key) ? implode(', ', $lastDocument->$key) : $lastDocument->$key) : '';
        //     } else {
        //         $previousValue = '';
        //     }

        //     // Only proceed if current value is not empty and different from previous value or comment is provided
        //     if ($currentValue !== '' && ($previousValue != $currentValue || !empty($request->comment))) {
        //         $history = new RootAuditTrial();
        //         $history->root_id = $root->id;
        //         $history->activity_type = $value;
        //         $history->previous = $previousValue;
        //         $history->current = $currentValue;
        //         $history->comment = !empty($request->comment) ? $request->comment : 'NA';
        //         $history->user_id = Auth::user()->id;
        //         $history->user_name = Auth::user()->name;
        //         $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //         $history->origin_state = $lastDocument ? $lastDocument->status : '';
        //         $history->change_to = 'Opened';
        //         $history->change_from = $lastDocument ? $lastDocument->status : 'Initiator';
        //         $history->action_name = 'Create';

        //         $history->save();
        //     }
        // }


        //     $lastDocument = RootAuditTrial::where('root_id', $root->id)->orderBy('created_at', 'desc')->first();

        // $why_why_chart = [
        //     'why_problem_statement' => 'Problem Statement',
        //     'why_1' => 'Why 1',
        //     'why_2' => 'Why 2',
        //     'why_3' => 'Why 3',
        //     'why_4' => 'Why 4',
        //     'why_5' => 'Why 5',
        //     'why_root_cause' => 'Root Cause',
        // ];

        // foreach ($why_why_chart as $key => $value) {
        //     // Get the current value from the request
        //     $currentValue = !empty($request->$key) ? (is_array($request->$key) ? implode(', ', $request->$key) : $request->$key) : '';

        //     // Get the previous value from the last document
        //     if ($lastDocument) {
        //         $previousValue = !empty($lastDocument->$key) ? (is_array($lastDocument->$key) ? implode(', ', $lastDocument->$key) : $lastDocument->$key) : '';
        //     } else {
        //         $previousValue = '';
        //     }

        //     // Only proceed if current value is not empty and different from previous value or comment is provided
        //     if ($currentValue !== '' && ($previousValue != $currentValue || !empty($request->comment))) {
        //         $history = new RootAuditTrial();
        //         $history->root_id = $root->id;
        //         $history->activity_type = $value;
        //         $history->previous = $previousValue;
        //         $history->current = $currentValue;
        //         $history->comment = !empty($request->comment) ? $request->comment : 'NA';
        //         $history->user_id = Auth::user()->id;
        //         $history->user_name = Auth::user()->name;
        //         $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //         $history->origin_state = $lastDocument ? $lastDocument->status : '';
        //         $history->change_to = 'Not Applicable';
        //         $history->change_from = $lastDocument ? $lastDocument->status : 'Initiator';
        //         $history->action_name = 'Update';

        //         $history->save();
        //     }
        // }



        //     $is_is_not_analysis  = [
        //         'what_will_be' => ' What / Will Be',
        //         'what_will_not_be' => 'what / Will Not Be',
        //         'what_rationable' => 'what / Rational',

        //         'where_will_be' => ' Where / Will Be',
        //         'where_will_not_be' => ' Where / Will Not Be',
        //         'where_rationable' => ' Where / Rational',

        //         'when_will_be' => ' When / Will Be',
        //         'when_will_not_be' => 'When / Will Not Be ',
        //         'when_rationable' => 'When / Retional ',

        //         'coverage_will_be' => 'Coverage / Will Be',
        //         'coverage_will_not_be' => 'Coverage / Will Not Be',
        //         'coverage_rationable' => 'Coverage / Retional',

        //         'who_will_be' => 'Who / will Be ',
        //         'who_will_not_be' => 'Who / Will Not Be',
        //         'who_rationable' => ' Who / Retional',
        //     ];

        //     foreach ($is_is_not_analysis as $key => $value) {
        //         // Get the current and previous values
        //         $currentValue = !empty($request->$key) ? (is_array($request->$key) ? implode(', ', $request->$key) : $request->$key) : '';
        //         $previousValue = !empty($lastDocument->$key) ? (is_array($lastDocument->$key) ? implode(', ', $lastDocument->$key) : $lastDocument->$key) : '';

        //         // Compare the values
        //         if ($previousValue != $currentValue || !empty($request->comment)) {
        //             $history = new RootAuditTrial();
        //             $history->root_id = $id;
        //             $history->activity_type = $value;
        //             $history->previous = $previousValue;
        //             $history->current = $currentValue;
        //             $history->comment = $request->comment;
        //             $history->user_id = Auth::user()->id;
        //             $history->user_name = Auth::user()->name;
        //             $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //             $history->origin_state = $lastDocument->status;
        //             $history->change_to = "Not Applicable";
        //             $history->change_from = $lastDocument->status;
        //             $history->action_name = 'Update';

        //             $history->save();
        //         }
        //     }



        //     $lastDocument = RootAuditTrial::where('root_id', $root->id)->orderBy('created_at', 'desc')->first();

        //     $root_case_grid = [
        //         'Root_Cause_Category' => 'Root Cause Category',
        //         'Root_Cause_Sub_Category' => 'Root Cause Sub Category',
        //         'Probability' => 'Probability',
        //         'Remarks' => 'Remarks',
        //     ];

        //     foreach ($root_case_grid as $key => $value) {
        //         // Get the current value from the request
        //         $currentValue = !empty($request->$key) ? (is_array($request->$key) ? implode(', ', $request->$key) : $request->$key) : '';

        //         // Get the previous value from the last document
        //         if ($lastDocument) {
        //             $previousValue = !empty($lastDocument->$key) ? (is_array($lastDocument->$key) ? implode(', ', $lastDocument->$key) : $lastDocument->$key) : '';
        //         } else {
        //             $previousValue = '';
        //         }

        //         // Only proceed if current value is not empty and different from previous value or comment is provided
        //         if ($currentValue !== '' && ($previousValue != $currentValue || !empty($request->comment))) {
        //             $history = new RootAuditTrial();
        //             $history->root_id = $root->id;
        //             $history->activity_type = $value;
        //             $history->previous = $previousValue;
        //             $history->current = $currentValue;
        //             $history->comment = !empty($request->comment) ? $request->comment : 'NA';
        //             $history->user_id = Auth::user()->id;
        //             $history->user_name = Auth::user()->name;
        //             $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //             $history->origin_state = $lastDocument ? $lastDocument->status : '';
        //             $history->change_to = 'Not Applicable';
        //             $history->change_from = $lastDocument ? $lastDocument->status : 'Initiator';
        //             $history->action_name = 'Update';

        //             $history->save();
        //         }
        //     }




        //     $failure_mode_grid = [
        //         'risk_factor' => 'Risk Factor',
        //         'risk_element' => 'Risk element',
        //         'problem_cause' => 'Probable cause of risk element',
        //         'existing_risk_control' => 'Existing Risk Controls',
        //         'initial_severity' => 'Initial Severity',
        //         'initial_probability' => 'Initial Probability',
        //         'initial_detectability' => 'Initial Detectability',
        //         'initial_rpn' => 'Initial RPN',
        //         'risk_acceptance' => 'Risk Acceptance',
        //         'risk_control_measure' => 'Proposed Additional Risk control measure',
        //         'residual_severity' => 'Residual Severity',
        //         'residual_probability' => 'Residual Probability',
        //         'residual_detectability' => 'Residual Detectability',
        //         'residual_rpn' => 'Residual RPN',
        //         'risk_acceptance2' => 'Risk Acceptance',
        //         'mitigation_proposal' => 'Mitigation proposal',
        //     ];

        //     foreach ($failure_mode_grid as $key => $value) {
        //         // Get the current and previous values
        //         $currentValue = !empty($request->$key) ? (is_array($request->$key) ? implode(', ', $request->$key) : $request->$key) : '';
        //         $previousValue = !empty($lastDocument->$key) ? (is_array($lastDocument->$key) ? implode(', ', $lastDocument->$key) : $lastDocument->$key) : '';

        //         // Compare the values
        //         if ($previousValue != $currentValue || !empty($request->comment)) {
        //             $history = new RootAuditTrial();
        //             $history->root_id = $id;
        //             $history->activity_type = $value;
        //             $history->previous = $previousValue;
        //             $history->current = $currentValue;
        //             $history->comment = $request->comment;
        //             $history->user_id = Auth::user()->id;
        //             $history->user_name = Auth::user()->name;
        //             $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //             $history->origin_state = $lastDocument->status;
        //             $history->change_to = "Not Applicable";
        //             $history->change_from = $lastDocument->status;
        //             $history->action_name = 'Update';

        //             $history->save();
        //         }
        //     }



        //---------------------------------------------------------------
        // if ($lastDocument->investigators != $root->investigators || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Investigators';
        //     $history->previous = $lastDocument->investigators;
        //     $history->current = $root->investigators;
        //     $history->comment = $request->investigators_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        // if ($lastDocument->cft_attchament_new != $root->cft_attchament_new || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Attachments';
        //     $history->previous = $lastDocument->attachments;
        //     $history->current = $root->attachments;
        //     $history->comment = $request->attachments_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        // if ($lastDocument->comments != $root->comments || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Comments';
        //     $history->previous = $lastDocument->comments;
        //     $history->current = $root->comments;
        //     $history->comment = $request->comments_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        // if ($lastDocument->lab_inv_concl != $root->lab_inv_concl || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Lab Inv Concl';
        //     $history->previous = $lastDocument->lab_inv_concl;
        //     $history->current = $root->lab_inv_concl;
        //     $history->comment = $request->lab_inv_concl_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        // if ($lastDocument->lab_inv_attach != $root->lab_inv_attach || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'lab Inv Attach';
        //     $history->previous = $lastDocument->lab_inv_attach;
        //     $history->current = $root->lab_inv_attach;
        //     $history->comment = $request->lab_inv_attach_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        // if ($lastDocument->qc_head_comments != $root->qc_head_comments || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Qc Head Comments';
        //     $history->previous = $lastDocument->qc_head_comments;
        //     $history->current = $root->qc_head_comments;
        //     $history->comment = $request->qc_head_comments_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        // if ($lastDocument->inv_attach != $root->inv_attach || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Inv Attach';
        //     $history->previous = $lastDocument->inv_attach;
        //     $history->current = $root->inv_attach;
        //     $history->comment = $request->inv_attach_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        // if ($lastDocument->due_date != $root->due_date || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Due Date';
        //     $history->previous = $lastDocument->due_date;
        //     $history->current = $root->due_date;
        //     $history->comment = $request->due_date_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        // if ($lastDocument->due_date != $root->due_date || !empty($request->comment)) {

        //     $history = new RootAuditTrial();
        //     $history->root_id = $id;
        //     $history->activity_type = 'Due Date';
        //     $history->previous = $lastDocument->due_date;
        //     $history->current = $root->due_date;
        //     $history->comment = $request->due_date_comment;
        //     $history->user_id = Auth::user()->id;
        //     $history->user_name = Auth::user()->name;
        //     $history->user_role = \Helpers::getRoleName(Auth::user()->role);
        //     $history->origin_state = $lastDocument->status;
        //     $history->change_to =   "Not Applicable";
        //     $history->change_from = $lastDocument->status;
        //     $history->action_name = 'Update';


        //     $history->save();
        // }
        toastr()->success("Record is update Successfully");
        return back();
    }

    public function root_show($id)
    {
        $data = RootCauseAnalysis::find($id);
        if (empty($data)) {
            toastr()->error('Invalid ID.');
            return back();
        }
        $data->record = str_pad($data->record, 4, '0', STR_PAD_LEFT);
        $data->assign_to_name = User::where('id', $data->assign_to)->value('name');
        $data->initiator_name = User::where('id', $data->initiator_id)->value('name');
       
        return view('frontend.root-cause-analysis.root_cause_analysisView', compact(
            'data'
        ));
    }

    public function root_send_stage(Request $request, $id)
    {


        if ($request->username == Auth::user()->emp_code && Hash::check($request->password, Auth::user()->password)) {
            $root = RootCauseAnalysis::find($id);
            $lastDocument =  RootCauseAnalysis::find($id);
            
            if ($root->stage == 1) {
                if (!$root->short_description || empty($root->assign_to) ||  empty($root->qa_reviewer) || empty($root->due_date) || empty($root->initiated_through) || empty($root->department) ) {

                    Session::flash('swal', [
                        'title' => 'Mandatory Fields Required!',
                        'message' => 'General Information Tab is yet to be filled',
                        'type' => 'warning',
                    ]);

                    return redirect()->back();
                } else {
                    Session::flash('swal', [
                        'type' => 'success',
                        'title' => 'Success',
                        'message' => 'Send for HOD review'
                    ]);
                }
                $root->stage = "2";
                $root->status = 'HOD Review';
                $root->acknowledge_by = Auth::user()->name;
                $root->acknowledge_on = Carbon::now()->format('d-M-Y');
                $root->ack_comments = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->activity_type = 'Acknowledge By ,Acknowledge On';
                $history->previous = "Opened";
                $history->current = $root->acknowledge_by;
                $history->comment = $request->comment;
                $history->action = 'Acknowledge';
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "HOD Review";
                $history->change_from = $lastDocument->status;
                $history->action_name = 'Update';

                $history->stage = 'HOD Review';
                if (is_null($lastDocument->acknowledge_by) || $lastDocument->acknowledge_by === '') {
                    $history->previous = "";
                } else {
                    $history->previous = $lastDocument->acknowledge_by . ' , ' . $lastDocument->acknowledge_on;
                }
                $history->current = $root->acknowledge_by . ' , ' . $root->acknowledge_on;
                if (is_null($lastDocument->acknowledge_by) || $lastDocument->acknowledge_by === '') {
                    $history->action_name = 'New';
                } else {
                    $history->action_name = 'Update';
                }
                $history->save();

               

                $list = Helpers::getHodUserList($root->division_id);
                foreach ($list as $u)
                {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {

                             try {

                                    $data = [
                                        'data' => $root,
                                        'site' => "RCA",
                                        'history' => "Acknowledge",
                                        'process' => 'Root Cause Analysis',
                                        'comment' => $request->comment,
                                        'user'=> Auth::user()->name
                                    ];

                                    SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                                } catch (\Exception $e) {
                                    \Log::error('Mail Error: ' . $e->getMessage());
                                }
                           
                        }
                    // }
                }
                $root->update();
                toastr()->success('Document Sent');
                return back();
            }
            if ($root->stage == 2) {
                if (!$root->hod_comments) {

                    Session::flash('swal', [
                        'title' => 'Mandatory Fields Required!',
                        'message' => 'HOD Review Comment is yet to be filled!',
                        'type' => 'warning',
                    ]);

                    return redirect()->back();
                } else {
                    Session::flash('swal', [
                        'type' => 'success',
                        'title' => 'Success',
                        'message' => 'Sent for Initial QA/CQA Review state'
                    ]);
                } 
                 // exetnsion child validation
                      $extensionchild = extension_new::where('parent_id', $id)
                    ->where('parent_type', 'RCA')
                    ->get();
                        $hasPending1 = false;
                    foreach ($extensionchild as $ext) {
                            $extensionchildStatus = trim(strtolower($ext->status));
                            if ($extensionchildStatus !== 'closed - done' && $extensionchildStatus !== 'closed - reject' && $extensionchildStatus !== 'closed cancelled' ) {
                                $hasPending1 = true;
                                break;
                            }
                        }

                    if ($hasPending1) {
                        // $extensionchildStatus = trim(strtolower($extensionchild->status));
                            Session::flash('swal', [
                                'title' => 'Extension Child Pending!',
                                'message' => 'You cannot proceed — Extension Child is still pending.',
                                'type' => 'warning',
                            ]);

                        return redirect()->back();
                        
                    } else {
                        // Flash message for success (when the form is filled correctly)
                        Session::flash('swal', [
                            'title' => 'Success!',
                            'message' => 'Sent for Next Stage',
                            'type' => 'success',
                        ]);
                    }
                $root->stage = "3";
                $root->status = 'Initial QA/CQA Review';
                $root->HOD_Review_Complete_By = Auth::user()->name;
                $root->HOD_Review_Complete_On = Carbon::now()->format('d-M-Y');
                $root->HOD_Review_Complete_Comment = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->activity_type = 'HOD Review Complete By,HOD Review Complete On';
                $history->previous = "HOD Review";
                $history->current = $root->HOD_Review_Complete_By;
                $history->comment = $request->comment;
                $history->action = 'HOD Review Complete';
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "Initial QA/CQA Review";
                $history->change_from = $lastDocument->status;
                $history->action_name = 'Update';
                $history->stage = 'Initial QA/CQA Review';
                if (is_null($lastDocument->HOD_Review_Complete_By) || $lastDocument->HOD_Review_Complete_By === '') {
                    $history->previous = "";
                } else {
                    $history->previous = $lastDocument->HOD_Review_Complete_By . ' , ' . $lastDocument->HOD_Review_Complete_On;
                }
                $history->current = $root->HOD_Review_Complete_By . ' , ' . $root->HOD_Review_Complete_On;
                if (is_null($lastDocument->HOD_Review_Complete_By) || $lastDocument->HOD_Review_Complete_By === '') {
                    $history->action_name = 'New';
                } else {
                    $history->action_name = 'Update';
                }
                $history->save();

                
                $list = Helpers::getQAUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                            // try {
                            //     Mail::send(
                            //         'mail.view-mail',
                            //         ['data' => $root, 'site'=>"RCA", 'history' => "HOD Review Complete", 'process' => 'Root Cause Analysis', 'comment' => $request->comment, 'user'=> Auth::user()->name],
                            //         function ($message) use ($email, $root) {
                            //             $message->to($email)
                            //             ->subject("Agio Notification: Root Cause Analysis, Record #" . str_pad($root->record, 4, '0', STR_PAD_LEFT) . " - Activity: HOD Review Complete Performed");
                            //         }
                            //     );
                            // } catch(\Exception $e) {
                            //     info('Error sending mail', [$e]);
                            // }

                            try {
                                $data = [
                                    'data' => $root,
                                    'site' => "RCA",
                                    'history' => "HOD Review Complete",
                                    'process' => 'Root Cause Analysis',
                                    'comment' => $request->comment,
                                    'user'=> Auth::user()->name
                                ];

                                SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                            } catch (\Exception $e) {
                                \Log::error('Mail Error: ' . $e->getMessage());
                            }
                        }
                    // }
                }
                $list = Helpers::getCQAUsersList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                            // try {
                            //     Mail::send(
                            //         'mail.view-mail',
                            //         ['data' => $root, 'site'=>"RCA", 'history' => "HOD Review Complete", 'process' => 'Root Cause Analysis', 'comment' => $request->comment, 'user'=> Auth::user()->name],
                            //         function ($message) use ($email, $root) {
                            //             $message->to($email)
                            //             ->subject("Agio Notification: Root Cause Analysis, Record #" . str_pad($root->record, 4, '0', STR_PAD_LEFT) . " - Activity: HOD Review Complete Performed");
                            //         }
                            //     );
                            // } catch(\Exception $e) {
                            //     info('Error sending mail', [$e]);
                            // }

                            try {
                                $data = [
                                    'data' => $root,
                                    'site' => "RCA",
                                    'history' => "HOD Review Complete",
                                    'process' => 'Root Cause Analysis',
                                    'comment' => $request->comment,
                                    'user'=> Auth::user()->name
                                ];

                                SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                            } catch (\Exception $e) {
                                \Log::error('Mail Error: ' . $e->getMessage());
                            }
                        }
                    // }
                }


                $root->update();
                toastr()->success('Document Sent');
                return back();
            }



            if ($root->stage == 3) {
                if (!$root->cft_comments_new) {

                    Session::flash('swal', [
                        'title' => 'Mandatory Fields Required!',
                        'message' => 'Initial QA/CQA Review Comments is yet to be filled!',
                        'type' => 'warning',
                    ]);

                    return redirect()->back();
                } else {
                    Session::flash('swal', [
                        'type' => 'success',
                        'title' => 'Success',
                        'message' => 'Sent for Investigation in Progress state'
                    ]);
                }
                $root->stage = "4";
                $root->status = "Investigation in Progress";
                $root->QQQA_Review_Complete_By = Auth::user()->name;
                $root->QQQA_Review_Complete_On = Carbon::now()->format('d-M-Y');
                $root->QAQQ_Review_Complete_comment = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->activity_type = 'QA Review Complete By,QA Review Complete On';
                $history->previous = "Initial QA/CQA Review";
                $history->current = $root->QQQA_Review_Complete_By;
                $history->comment = $request->comment;
                $history->action = 'QA Review Complete';
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "Investigation in Progress";
                $history->change_from = $lastDocument->status;
                $history->action_name = 'Update';
                $history->stage = 'Investigation in Progress';
                if (is_null($lastDocument->QQQA_Review_Complete_By) || $lastDocument->QQQA_Review_Complete_By === '') {
                    $history->previous = "";
                } else {
                    $history->previous = $lastDocument->QQQA_Review_Complete_By . ' , ' . $lastDocument->QQQA_Review_Complete_On;
                }
                $history->current = $root->QQQA_Review_Complete_By . ' , ' . $root->QQQA_Review_Complete_On;
                if (is_null($lastDocument->QQQA_Review_Complete_By) || $lastDocument->QQQA_Review_Complete_By === '') {
                    $history->action_name = 'New';
                } else {
                    $history->action_name = 'Update';
                }

                $history->save();

                $list = Helpers::getInitiatorUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                             try {

                        $data = [
                            'data' => $root,
                            'site' => "RCA",
                            'history' => "QA/CQA Review Complete",
                            'process' => 'Root Cause Analysis',
                            'comment' => $request->comment,
                            'user'=> Auth::user()->name
                        ];

                        SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                    } catch (\Exception $e) {
                        \Log::error('Mail Error: ' . $e->getMessage());
                    }
                        }
                    // }
                }

                $root->update();
                toastr()->success('Document Sent');
                return back();
            }
            if ($root->stage == 4) {
                
                // exetnsion child validation
                $extensionchild = extension_new::where('parent_id', $id)
                ->where('parent_type', 'RCA')
                ->get();
                    $hasPending1 = false;
                foreach ($extensionchild as $ext) {
                        $extensionchildStatus = trim(strtolower($ext->status));
                        if ($extensionchildStatus !== 'closed - done' && $extensionchildStatus !== 'closed - reject' && $extensionchildStatus !== 'closed cancelled' ) {
                            $hasPending1 = true;
                            break;
                        }
                    }

                if ($hasPending1) {
                    // $extensionchildStatus = trim(strtolower($extensionchild->status));
                        Session::flash('swal', [
                            'title' => 'Extension Child Pending!',
                            'message' => 'You cannot proceed — some Extension Child is still pending.',
                            'type' => 'warning',
                        ]);

                    return redirect()->back();
                    
                } else {
                    // Flash message for success (when the form is filled correctly)
                    Session::flash('swal', [
                        'title' => 'Success!',
                        'message' => 'Sent for Next Stage',
                        'type' => 'success',
                    ]);
                }

                $actionchilds = ActionItem::where('parent_id', $id)
                    ->where('parent_type', 'RCA')
                    ->get();
                        $hasPendingaction = false;
                    foreach ($actionchilds as $ext) {
                            $actionchildstatus = trim(strtolower($ext->status));
                            if ($actionchildstatus !== 'closed - done' && $actionchildstatus !== 'closed-cancelled') {
                                $hasPendingaction = true;
                                break;
                            }
                        }
                if ($hasPendingaction) {
                    // $actionchildstatus = trim(strtolower($extensionchild->status));
                    if ($hasPendingaction) {
                        Session::flash('swal', [
                            'title' => 'Action Item Child Pending!',
                            'message' => 'You cannot proceed — some Action Item Child is still pending.',
                            'type' => 'warning',
                        ]);

                    return redirect()->back();
                    }
                } else {
                    // Flash message for success (when the form is filled correctly)
                    Session::flash('swal', [
                        'title' => 'Success!',
                        'message' => 'Document Sent',
                        'type' => 'success',
                    ]);
                }
                if (!$root->objective) {
                    Session::flash('swal', [
                        'title' => 'Mandatory Fields Required!',
                        'message' => 'Root cause field is yet to be filled!',
                        'type' => 'warning',
                    ]);
                    return redirect()->back();
                }
                else {
                    Session::flash('swal', [
                        'type' => 'success',
                        'title' => 'Success',
                        'message' => 'Sent for HOD Final Review state'
                    ]);
                }
           


               $objective = trim(strip_tags($root->objective ?? ''));
                $scope = trim(strip_tags($root->scope ?? ''));
                $problem_statement_rca = trim(strip_tags($root->problem_statement_rca ?? ''));
                $requirement = trim(strip_tags($root->requirement ?? ''));
                $immediate_action = trim(strip_tags($root->immediate_action ?? ''));
                $root_cause = trim(strip_tags($root->root_cause ?? ''));
                $impact_risk_assessment = trim(strip_tags($root->impact_risk_assessment ?? ''));
                $capa = trim(strip_tags($root->capa ?? ''));
                $investigation_summary_rca = trim(strip_tags($root->investigation_summary_rca ?? ''));
                $investigation_team = trim(strip_tags($root->investigation_team ?? ''));
                $root_cause_methodology = trim(strip_tags($root->root_cause_methodology ?? ''));
                $investigation_attachment = trim(strip_tags($root->investigation_attachment ?? ''));


                if (
                    empty($objective) ||
                    empty($scope) ||
                    empty($problem_statement_rca) ||
                    empty($requirement) ||
                    empty($immediate_action) ||
                    empty($root_cause) ||
                    empty($impact_risk_assessment) ||
                    empty($capa) ||
                    empty($investigation_team) ||
                    empty($root_cause_methodology) ||
                    empty($investigation_summary_rca) || empty($investigation_attachment)
                ) {

                    Session::flash('swal', [
                        'type' => 'warning',
                        'title' => 'Mandatory Fields!',
                        'message' => 'Investigation and Root Cause tab is yet to be filled.'
                    ]);

                    return redirect()->back();

                } else {

                    Session::flash('swal', [
                        'type' => 'success',
                        'title' => 'Success',
                        'message' => 'Sent for Next Stage'
                    ]);
                }
                
                $root->stage = "5";
                $root->status = 'HOD Final Review';
                $root->submitted_by = Auth::user()->name;
                $root->submitted_on = Carbon::now()->format('d-M-Y');
                $root->qa_comments_new = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->activity_type = 'Submit By,Submit On';
                $history->previous = "Investigation in Progress";
                $history->current = $root->submitted_by;
                $history->comment = $request->comment;
                $history->action = 'Submit';
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "HOD Final Review";
                $history->change_from = $lastDocument->status;
                $history->action_name = 'Update';
                $history->stage = 'HOD Final Review';
                if (is_null($lastDocument->submitted_by) || $lastDocument->submitted_by === '') {
                    $history->previous = "";
                } else {
                    $history->previous = $lastDocument->submitted_by . ' , ' . $lastDocument->submitted_on;
                }
                $history->current = $root->submitted_by . ' , ' . $root->submitted_on;

                if (is_null($lastDocument->submitted_by) || $lastDocument->submitted_by === '') {
                    $history->action_name = 'New';
                } else {
                    $history->action_name = 'Update';
                }
                $history->save();

              
                $list = Helpers::getHodUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                             try {

                        $data = [
                            'data' => $root,
                            'site' => "RCA",
                            'history' => "Submit",
                            'process' => 'Root Cause Analysis',
                            'comment' => $request->comment,
                            'user'=> Auth::user()->name
                        ];

                        SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                    } catch (\Exception $e) {
                        \Log::error('Mail Error: ' . $e->getMessage());
                    }
                        }
                    // }
                }

                $root->update();
                toastr()->success('Document Sent');
                return back();
            }


            if ($root->stage == 5) {
                if (!$root->hod_final_comments) {

                    Session::flash('swal', [
                        'title' => 'Mandatory Fields Required!',
                        'message' => 'HOD Final Review Comments is yet to be filled!',
                        'type' => 'warning',
                    ]);

                    return redirect()->back();
                } else {
                    Session::flash('swal', [
                        'type' => 'success',
                        'title' => 'Success',
                        'message' => 'Sent for Final QA/CQA Review state'
                    ]);
                }
                 // exetnsion child validation
                      $extensionchild = extension_new::where('parent_id', $id)
                    ->where('parent_type', 'RCA')
                    ->get();
                        $hasPending1 = false;
                    foreach ($extensionchild as $ext) {
                            $extensionchildStatus = trim(strtolower($ext->status));
                            if ($extensionchildStatus !== 'closed - done' && $extensionchildStatus !== 'closed - reject' && $extensionchildStatus !== 'closed cancelled') {
                                $hasPending1 = true;
                                break;
                            }
                        }

                    if ($hasPending1) {
                        // $extensionchildStatus = trim(strtolower($extensionchild->status));
                            Session::flash('swal', [
                                'title' => 'Extension Child Pending!',
                                'message' => 'You cannot proceed until Extension Child .',
                                'type' => 'warning',
                            ]);

                        return redirect()->back();
                        
                    } else {
                        // Flash message for success (when the form is filled correctly)
                        Session::flash('swal', [
                            'title' => 'Success!',
                            'message' => 'Sent for Next Stage',
                            'type' => 'success',
                        ]);
                    }
                $root->stage = "6";
                $root->status = "Final QA/CQA Review";
                $root->HOD_Final_Review_Complete_By = Auth::user()->name;
                $root->HOD_Final_Review_Complete_On = Carbon::now()->format('d-M-Y');
                $root->HOD_Final_Review_Complete_Comment = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->activity_type = 'HOD Final Review Complete By,HOD Final Review Complete On';
                $history->previous = "HOD Final Review";
                $history->current = $root->HOD_Final_Review_Complete_By;
                $history->action = 'HOD Final Review Complete';
                $history->comment = $request->comment;
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "Final QA/CQA Review";
                $history->change_from = $lastDocument->status;
                $history->stage = 'Final QA/CQA Review';
                $history->action_name = 'Update';
                if (is_null($lastDocument->HOD_Final_Review_Complete_By) || $lastDocument->HOD_Final_Review_Complete_By === '') {
                    $history->previous = "";
                } else {
                    $history->previous = $lastDocument->HOD_Final_Review_Complete_By . ' , ' . $lastDocument->HOD_Final_Review_Complete_On;
                }
                $history->current = $root->HOD_Final_Review_Complete_By . ' , ' . $root->HOD_Final_Review_Complete_On;
                if (is_null($lastDocument->HOD_Final_Review_Complete_By) || $lastDocument->HOD_Final_Review_Complete_By === '') {
                    $history->action_name = 'New';
                } else {
                    $history->action_name = 'Update';
                }
                $history->save();

               
                $list = Helpers::getQAUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                             try {

                        $data = [
                            'data' => $root,
                            'site' => "RCA",
                            'history' => "HOD Final Review Complete",
                            'process' => 'Root Cause Analysis',
                            'comment' => $request->comment,
                            'user'=> Auth::user()->name
                        ];

                        SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                    } catch (\Exception $e) {
                        \Log::error('Mail Error: ' . $e->getMessage());
                    }
                        }
                    // }
                }

                
                $list = Helpers::getCQAUsersList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                            // try {
                            //     Mail::send(
                            //         'mail.view-mail',
                            //         ['data' => $root, 'site'=>"RCA", 'history' => "HOD Final Review Complete", 'process' => 'Root Cause Analysis', 'comment' => $request->comment, 'user'=> Auth::user()->name],
                            //         function ($message) use ($email, $root) {
                            //             $message->to($email)
                            //             ->subject("Agio Notification: Root Cause Analysis, Record #" . str_pad($root->record, 4, '0', STR_PAD_LEFT) . " - Activity: HOD Final Review Complete Performed");
                            //         }
                            //     );
                            // } catch(\Exception $e) {
                            //     info('Error sending mail', [$e]);
                            // }

                            try {

                                $data = [
                                    'data' => $root,
                                    'site' => "RCA",
                                    'history' => "HOD Final Review Complete",
                                    'process' => 'Root Cause Analysis',
                                    'comment' => $request->comment,
                                    'user'=> Auth::user()->name
                                ];

                                SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                            } catch (\Exception $e) {
                                \Log::error('Mail Error: ' . $e->getMessage());
                            }
                        }
                    // }
                }

                $root->update();
                toastr()->success('Document Sent');
                return back();
            }
            if ($root->stage == 6) {
                if (!$root->qa_final_comments) {

                    Session::flash('swal', [
                        'title' => 'Mandatory Fields Required!',
                        'message' => 'QA/CQA Final Review Comments is yet to be filled!',
                        'type' => 'warning',
                    ]);

                    return redirect()->back();
                } else {
                    Session::flash('swal', [
                        'type' => 'success',
                        'title' => 'Success',
                        'message' => 'Sent for QAH/CQAH/designee Final Review state'
                    ]);
                }
                 // exetnsion child validation
                      $extensionchild = extension_new::where('parent_id', $id)
                    ->where('parent_type', 'RCA')
                    ->get();
                        $hasPending1 = false;
                    foreach ($extensionchild as $ext) {
                            $extensionchildStatus = trim(strtolower($ext->status));
                            if ($extensionchildStatus !== 'closed - done' && $extensionchildStatus !== 'closed - reject' && $extensionchildStatus !== 'closed cancelled') {
                                $hasPending1 = true;
                                break;
                            }
                        }

                    if ($hasPending1) {
                        // $extensionchildStatus = trim(strtolower($extensionchild->status));
                            Session::flash('swal', [
                                'title' => 'Extension Child Pending!',
                                'message' => 'You cannot proceed until Extension Child.',
                                'type' => 'warning',
                            ]);

                        return redirect()->back();
                        
                    } else {
                        // Flash message for success (when the form is filled correctly)
                        Session::flash('swal', [
                            'title' => 'Success!',
                            'message' => 'Sent for Next Stage',
                            'type' => 'success',
                        ]);
                    }
                $root->stage = "7";
                $root->status = "QAH/CQAH Final Approval";
                $root->Final_QA_Review_Complete_By = Auth::user()->name;
                $root->Final_QA_Review_Complete_On = Carbon::now()->format('d-M-Y');
                $root->Final_QA_Review_Complete_Comment = $request->comment;


                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->activity_type = 'Final QA/CQA Review Complete By,Final QA/CQA Review Complete ON';
                // $history->previous = $lastDocument;
                $history->current = $root->Final_QA_Review_Complete_By;
                $history->comment = $request->comment;
                $history->user_id = Auth::user()->id;
                $history->action = 'Final QA/CQA Review Complete';
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->change_to =   "QAH/CQAH Final Approval";
                $history->change_from = $lastDocument->status;
                $history->action_name = 'Update';

                $history->stage = 'QAH/CQAH Final Approval';
                if (is_null($lastDocument->Final_QA_Review_Complete_By) || $lastDocument->Final_QA_Review_Complete_By === '') {
                    $history->previous = "";
                } else {
                    $history->previous = $lastDocument->Final_QA_Review_Complete_By . ' , ' . $lastDocument->Final_QA_Review_Complete_On;
                }
                $history->current = $root->Final_QA_Review_Complete_By . ' , ' . $root->Final_QA_Review_Complete_On;
                if (is_null($lastDocument->Final_QA_Review_Complete_By) || $lastDocument->Final_QA_Review_Complete_By === '') {
                    $history->action_name = 'New';
                } else {
                    $history->action_name = 'Update';
                }
                $history->save();

                $list = Helpers::getQAHeadUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                           try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "final QA/CQA Review Complete",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                        }
                    // }
                }

                
                $list = Helpers::getCQAHeadUsersList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                           try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "final QA/CQA Review Complete",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                        }
                    // }
                }
                $root->update();
                toastr()->success('Document Sent');
                return back();
            }


            if ($root->stage == 7) {
                if (!$root->qah_final_comments) {

                    Session::flash('swal', [
                        'title' => 'Mandatory Fields Required!',
                        'message' => 'QAH/CQAH/designee Final Approval Comment  is yet to be filled!',
                        'type' => 'warning',
                    ]);

                    return redirect()->back();
                } else {
                    Session::flash('swal', [
                        'type' => 'success',
                        'title' => 'Success',
                        'message' => 'Sent for Closed - Done'
                    ]);
                }
                // exetnsion child validation
                      $extensionchild = extension_new::where('parent_id', $id)
                    ->where('parent_type', 'RCA')
                    ->get();
                        $hasPending1 = false;
                    foreach ($extensionchild as $ext) {
                            $extensionchildStatus = trim(strtolower($ext->status));
                            if ($extensionchildStatus !== 'closed - done' && $extensionchildStatus !== 'closed - reject' && $extensionchildStatus !== 'closed cancelled') {
                                $hasPending1 = true;
                                break;
                            }
                        }

                    if ($hasPending1) {
                        // $extensionchildStatus = trim(strtolower($extensionchild->status));
                            Session::flash('swal', [
                                'title' => 'Extension Child Pending!',
                                'message' => 'You cannot proceed until Extension Child',
                                'type' => 'warning',
                            ]);

                        return redirect()->back();
                        
                    } else {
                        // Flash message for success (when the form is filled correctly)
                        Session::flash('swal', [
                            'title' => 'Success!',
                            'message' => 'Sent for Next Stage',
                            'type' => 'success',
                        ]);
                    }

                $root->stage = "8";
                $root->status = "Closed - Done";
                $root->evaluation_complete_by = Auth::user()->name;
                $root->evaluation_complete_on = Carbon::now()->format('d-M-Y');
                $root->evalution_Closure_comment = $request->comment;
                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->activity_type = 'QAH/CQAH Closure By,QAH/CQAH Closure On';
                $history->current = $root->evaluation_complete_by;
                $history->comment = $request->comment;
                $history->user_id = Auth::user()->id;
                $history->action = 'QAH/CQAH Closure';
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                // $history->origin_state = $lastDocument->status;
                $history->change_to =   "Closed - Done";
                $history->change_from = $lastDocument->status;
                $history->action_name = 'Update';
                // $history->stage = 'Completed';


                $history->stage = 'Closed - Done';
                if (is_null($lastDocument->evaluation_complete_by) || $lastDocument->evaluation_complete_by === '') {
                    $history->previous = "";
                } else {
                    $history->previous = $lastDocument->evaluation_complete_by . ' , ' . $lastDocument->evaluation_complete_on;
                }
                $history->current = $root->evaluation_complete_by . ' , ' . $root->evaluation_complete_on;
                if (is_null($lastDocument->evaluation_complete_by) || $lastDocument->evaluation_complete_by === '') {
                    $history->action_name = 'New';
                } else {
                    $history->action_name = 'Update';
                }
                $history->save();
                
            $users = collect(Helpers::getQAUserList($root->division_id))
                        ->merge(Helpers::getInitiatorUserList($root->division_id))
                        ->merge(Helpers::getHodUserList($root->division_id));
            $emails = $users->map(function ($u) {
                                    return Helpers::getUserEmail($u->user_id);
                                })
                                ->filter() 
                                ->unique()
                                ->values();


                foreach ($emails as $email) {
                   try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "QAH/CQAH Closure",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                }
                $root->update();
                toastr()->success('Document Sent');
                return back();
            }
        } else {
            toastr()->error('E-signature Not match');
            return back();
        }
    }

    public function root_Cancel(Request $request, $id)
    {
        if ($request->username == Auth::user()->emp_code && Hash::check($request->password, Auth::user()->password)) {
            $root = RootCauseAnalysis::find($id);
            $lastDocument =  RootCauseAnalysis::find($id);
            $data =  RootCauseAnalysis::find($id);

            $root->stage = "0";
            $root->status = "Closed-Cancelled";
            $root->cancelled_by = Auth::user()->name;
            $root->cancelled_on = Carbon::now()->format('d-M-Y');
            $root->cancel_comment = $request->comment;

               $childCapas = Capa::where('parent_id', $id)
                ->where('parent_type', 'RCA')
                ->get();

            if ($childCapas->count() > 0) {

                foreach ($childCapas as $capa) {
                    $lastDocument = clone $capa; // save old state for history

                    // 🔹 2. Update CAPA fields
                    $capa->stage = "0";
                    $capa->status = "Closed-Cancelled";
                    $capa->cancelled_by = Auth::user()->name;
                    $capa->cancelled_on = Carbon::now()->format('d-M-Y');
                    $capa->cancel_comment = $request->comment;
                    $capa->save();

                    // 🔹 3. Create Audit Trail
                    $history = new CapaAuditTrial();
                    $history->capa_id = $capa->id;
                    $history->activity_type = 'Cancel By, Cancel On';
                    $history->action = 'Cancel';
                    $history->comment = $request->comment;
                    $history->user_id = Auth::user()->id;
                    $history->user_name = Auth::user()->name;
                    $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                    $history->origin_state = $lastDocument->status;
                    $history->change_from = $lastDocument->status;
                    $history->change_to = "Closed-Cancelled";
                    $history->stage = 'Cancelled';

                    // Previous / Current audit info
                    $history->previous = $lastDocument->cancelled_by
                        ? $lastDocument->cancelled_by . ' , ' . $lastDocument->cancelled_on
                        : '';
                    $history->current = $capa->cancelled_by . ' , ' . $capa->cancelled_on;
                    $history->action_name = $lastDocument->cancelled_by ? 'Update' : 'New';

                    $history->save();
                }
            }
                $childActionItems = ActionItem::where('parent_id', $id)
                ->where('parent_type', 'RCA')
                ->get();

            if ($childActionItems->count() > 0) {
                foreach ($childActionItems as $actionItem) {
                    $lastopenState = clone $actionItem; // save previous values before update

                    // 🔹 Update fields
                    $actionItem->stage = "0";
                    $actionItem->status = "Closed-Cancelled";
                    $actionItem->cancelled_by = Auth::user()->name;
                    $actionItem->cancelled_on = Carbon::now()->format('d-M-Y');
                    $actionItem->cancelled_comment = $request->comment;
                    $actionItem->save();

                    // 🔹 Create history record
                    $history = new ActionItemHistory();
                    $history->cc_id = $actionItem->id;
                    $history->action = "Cancel";
                    $history->activity_type = 'Cancel By, Cancel On';
                    $history->comment = $request->comment;
                    $history->user_id = Auth::user()->id;
                    $history->user_name = Auth::user()->name;
                    $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                    $history->origin_state = $lastopenState->status;
                    $history->change_from = $lastopenState->status;
                    $history->change_to = "Closed-Cancelled";
                    $history->stage = "Cancelled";

                    // 🔹 Previous & Current info
                    $history->previous = $lastopenState->cancelled_by
                        ? $lastopenState->cancelled_by . ' , ' . $lastopenState->cancelled_on
                        : '';
                    $history->current = $actionItem->cancelled_by . ' , ' . $actionItem->cancelled_on;
                    $history->action_name = $lastopenState->cancelled_by ? 'Update' : 'New';

                    $history->save();
                }
            }

               $childExtensions = extension_new::where('parent_id', $id)
                    ->where('parent_type', 'RCA')
                    ->get();

                if ($childExtensions->count() > 0) {
                    foreach ($childExtensions as $ext) {
                        $lastDocument = clone $ext; // store previous values

                        // 🔹 Update each child extension
                        $ext->status = "Closed Cancelled";
                        $ext->stage = "0";
                        $ext->reject_by = Auth::user()->name;
                        $ext->reject_on = Carbon::now()->format('d-M-Y');
                        $ext->reject_comment = $request->comment;
                        $ext->save();

                        // 🔹 Add Audit Trail
                        $history = new ExtensionNewAuditTrail();
                        $history->extension_id = $ext->id;
                        $history->activity_type = 'Cancel By, Cancel On';
                        $history->action = 'Cancel';
                        $history->comment = $request->comment;
                        $history->user_id = Auth::user()->id;
                        $history->user_name = Auth::user()->name;
                        $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                        $history->origin_state = $lastDocument->status;
                        $history->change_from = $lastDocument->status;
                        $history->change_to = "Closed - Cancelled";
                        $history->stage = 'Closed - Cancelled';

                        // Previous/Current data tracking
                        $history->previous = $lastDocument->reject_by
                            ? $lastDocument->reject_by . ' , ' . $lastDocument->reject_on
                            : '';
                        $history->current = $ext->reject_by . ' , ' . $ext->reject_on;
                        $history->action_name = $lastDocument->reject_by ? 'Update' : 'New';

                        $history->save();
                    }
                }
           

            $history = new RootAuditTrial();
            $history->root_id = $id;
            $history->activity_type = 'Cancelled By,Cancelled On';
            // $history->previous = $lastDocument->cancelled_by;
            $history->previous = "";
            $history->current = $root->cancelled_by;
            $history->comment = $request->comment;
            $history->user_id = Auth::user()->id;
            $history->action = "Cancel";
            $history->user_name = Auth::user()->name;
            $history->user_role = \Helpers::getRoleName(Auth::user()->role);
            $history->origin_state = $lastDocument->status;
            $history->change_to =   "Closed-Cancelled";
            $history->change_from = $lastDocument->status;

            $history->stage = 'Cancelled ';
            if (is_null($lastDocument->cancelled_by) || $lastDocument->cancelled_by === '') {
                $history->previous = "";
            } else {
                $history->previous = $lastDocument->cancelled_by . ' , ' . $lastDocument->cancelled_on;
            }
            $history->current = $root->cancelled_by . ' , ' . $root->cancelled_on;
            if (is_null($lastDocument->cancelled_by) || $lastDocument->cancelled_by === '') {
                $history->action_name = 'New';
            } else {
                $history->action_name = 'Update';
            }
            $history->save();

          $list = Helpers::getHodUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                            try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "Closed-Cancelled",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                        }
                    // }
                }
          
                $list = Helpers::getQAUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                           try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "Clossed-Cancelled",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                        }
                    // }
                }

            $root->update();
            $history = new RootCauseAnalysisHistory();
            $history->type = "Root Cause Analysis";
            $history->doc_id = $id;
            $history->user_id = Auth::user()->id;
            $history->user_name = Auth::user()->name;
            $history->stage_id = $root->stage;
            $history->status = $root->status;
            $history->save();
            toastr()->success('Document Sent');
            return back();
        } else {
            toastr()->error('E-signature Not match');
            return back();
        }
    }

    public function root_reject(Request $request, $id)
    {
        if ($request->username == Auth::user()->emp_code && Hash::check($request->password, Auth::user()->password)) {
            $root = RootCauseAnalysis::find($id);
            // $root = RootCauseAnalysis::find($id);
            $lastDocument =  RootCauseAnalysis::find($id);

            if ($root->stage == 2) {
                $root->stage = "1";
                $root->status = "Opened";

                $root->More_Info_ack_by = Auth::user()->name;
                $root->More_Info_ack_on = Carbon::now()->format('d-M-Y');
                $root->More_Info_ack_comment = $request->comment;

                // $capa->cft_comments_new = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->previous = "Not Applicable";
                $history->activity_type = 'Not Applicable';
                $history->current = "Not Applicable";
                $history->comment = $request->comment;
                $history->action  = "More Information Required";
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "Opened";
                $history->change_from = $lastDocument->status;
                $history->action_name = "Not Applicable";
                $history->stage = 'Opened';
                // if (is_null($lastDocument->More_Info_ack_by) || $lastDocument->More_Info_ack_by === '') {
                //     $history->previous = "";
                // } else {
                //     $history->previous = $lastDocument->More_Info_ack_by . ' , ' . $lastDocument->More_Info_ack_on;
                // }
                // $history->current = $capa->More_Info_ack_by . ' , ' . $capa->More_Info_ack_on;
                // if (is_null($lastDocument->More_Info_ack_by) || $lastDocument->More_Info_ack_by === '') {
                //     $history->action_name = 'New';
                // } else {
                //     $history->action_name ="Not Applicable";
                // }
                $history->save();

                $list = Helpers::getInitiatorUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                             try {

                                $data = [
                                    'data' => $root,
                                    'site' => "RCA",
                                    'history' => "More Information Required",
                                    'process' => 'Root Cause Analysis',
                                    'comment' => $request->comment,
                                    'user'=> Auth::user()->name
                                ];

                                SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                            } catch (\Exception $e) {
                                \Log::error('Mail Error: ' . $e->getMessage());
                            }
                        }
                    // }
                }
               
                $root->update();
                toastr()->success('Document Sent');
                return back();
            }

            if ($root->stage == 3) {
                $root->stage = "2";
                $root->status = "HOD Review";

                $root->More_Info_hrc_by = Auth::user()->name;
                $root->More_Info_hrc_on = Carbon::now()->format('d-M-Y');
                $root->More_Info_hrc_comment = $request->comment;

                // $capa->cft_comments_new = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->previous = "Not Applicable";
                $history->activity_type = 'Not Applicable';
                // $history->previous = $lastDocument->More_Info_hrc_by;
                $history->current = "Not Applicable";
                $history->comment = $request->comment;
                $history->action  = "More Information Required";
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "HOD Review";
                $history->change_from = $lastDocument->status;
                $history->action_name = "Not Applicable";
                $history->stage = 'HOD Review';
                // if (is_null($lastDocument->More_Info_hrc_by) || $lastDocument->More_Info_hrc_by === '') {
                //     $history->previous = "";
                // } else {
                //     $history->previous = $lastDocument->More_Info_hrc_by . ' , ' . $lastDocument->More_Info_hrc_on;
                // }
                // $history->current = $capa->More_Info_hrc_by . ' , ' . $capa->More_Info_hrc_on;
                // if (is_null($lastDocument->More_Info_hrc_by) || $lastDocument->More_Info_hrc_by === '') {
                //     $history->action_name = 'New';
                // } else {
                //     $history->action_name ="Not Applicable";
                // }
                $history->save();

                $list = Helpers::getHodUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                            // try {
                            //     Mail::send(
                            //         'mail.view-mail',
                            //         ['data' => $root, 'site'=>"RCA", 'history' => "More Information Required", 'process' => 'Root Cause Analysis', 'comment' => $request->comment, 'user'=> Auth::user()->name],
                            //         function ($message) use ($email, $root) {
                            //             $message->to($email)
                            //             ->subject("Agio Notification: Root Cause Analysis, Record #" . str_pad($root->record, 4, '0', STR_PAD_LEFT) . " - Activity: More Information Required Performed");
                            //         }
                            //     );
                            // } catch(\Exception $e) {
                            //     info('Error sending mail', [$e]);
                            // }

                            try {
                                $data = [
                                    'data' => $root,
                                    'site' => "RCA",
                                    'history' => "More Information Required",
                                    'process' => 'Root Cause Analysis',
                                    'comment' => $request->comment,
                                    'user'=> Auth::user()->name
                                ];

                                SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                            } catch (\Exception $e) {
                                \Log::error('Mail Error: ' . $e->getMessage());
                            }
                        }
                    // }
                }
               
                $root->update();

                toastr()->success('Document Sent');
                return back();
            }
            if ($root->stage == 4) {
                $root->stage = "3";
                $root->status = "Initial QA/CQA Review";

                $root->More_Info_qac_by = Auth::user()->name;
                $root->More_Info_qac_on = Carbon::now()->format('d-M-Y');
                $root->More_Info_qac_comment = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->previous = "Not Applicable";
                $history->activity_type = 'Not Applicable';
                // $history->previous = $lastDocument->More_Info_qac_by;
                $history->current = "Not Applicable";
                $history->comment = $request->comment;
                $history->action  = "More Information Required";
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "Initial QA/CQA Review";
                $history->change_from = $lastDocument->status;
                $history->action_name = "Not Applicable";
                $history->stage = 'Initial QA/CQA Review';
                // if (is_null($lastDocument->More_Info_qac_by) || $lastDocument->More_Info_qac_by === '') {
                //     $history->previous = "";
                // } else {
                //     $history->previous = $lastDocument->More_Info_qac_by . ' , ' . $lastDocument->More_Info_qac_on;
                // }
                // $history->current = $capa->More_Info_qac_by . ' , ' . $capa->More_Info_qac_on;
                // if (is_null($lastDocument->More_Info_qac_by) || $lastDocument->More_Info_qac_by === '') {
                //     $history->action_name = 'New';
                // } else {
                //     $history->action_name ="Not Applicable";
                // }
                $history->save();

                $list = Helpers::getCQAUsersList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                            try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "More Information Required",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                        }
                    // }
                }
    
                $list = Helpers::getQAUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                           try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "More Information Required",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                        }
                    // }
                }

                $root->update();

                toastr()->success('Document Sent');
                return back();
            }
            if ($root->stage == 5) {
                $root->stage = "4";
                $root->status = "Investigation in Progress";

                $root->More_Info_sub_by = Auth::user()->name;
                $root->More_Info_sub_on = Carbon::now()->format('d-M-Y');
                $root->More_Info_sub_comment = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->previous = "Not Applicable";
                $history->activity_type = 'Not Applicable';
                // $history->previous = $lastDocument->More_Info_sub_by;
                $history->current = "Not Applicable";
                $history->comment = $request->comment;
                $history->action  = "More Information Required";
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "Investigation in Progress";
                $history->change_from = $lastDocument->status;
                $history->action_name = "Not Applicable";
                $history->stage = 'Investigation in Progress';
                // if (is_null($lastDocument->More_Info_sub_by) || $lastDocument->More_Info_sub_by === '') {
                //     $history->previous = "";
                // } else {
                //     $history->previous = $lastDocument->More_Info_sub_by . ' , ' . $lastDocument->More_Info_sub_on;
                // }
                // $history->current = $capa->More_Info_sub_by . ' , ' . $capa->More_Info_sub_on;
                // if (is_null($lastDocument->More_Info_sub_by) || $lastDocument->More_Info_sub_by === '') {
                //     $history->action_name = 'New';
                // } else {
                //     $history->action_name ="Not Applicable";
                // }
                $history->save();

                $list = Helpers::getInitiatorUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                             try {
                                $data = [
                                    'data' => $root,
                                    'site' => "RCA",
                                    'history' => "More Information Required",
                                    'process' => 'Root Cause Analysis',
                                    'comment' => $request->comment,
                                    'user'=> Auth::user()->name
                                ];

                                SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                            } catch (\Exception $e) {
                                \Log::error('Mail Error: ' . $e->getMessage());
                            }
                        }
                    // }
                }

                $root->update();

                toastr()->success('Document Sent');
                return back();
            }
            if ($root->stage == 6) {
                $root->stage = "5";
                $root->status = "HOD Final Review";

                $root->More_Info_hfr_by = Auth::user()->name;
                $root->More_Info_hfr_on = Carbon::now()->format('d-M-Y');
                $root->More_Info_hfr_comment = $request->comment;

                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->previous = "Not Applicable";
                $history->activity_type = 'Not Applicable';
                // $history->previous = $lastDocument->More_Info_hfr_by;
                $history->current = "Not Applicable";
                $history->comment = $request->comment;
                $history->action  = "More Information Required";
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "HOD Final Review";
                $history->change_from = $lastDocument->status;
                $history->action_name = "Not Applicable";
                $history->stage = 'HOD Final Review';
                // if (is_null($lastDocument->More_Info_hfr_by) || $lastDocument->More_Info_hfr_by === '') {
                //     $history->previous = "";
                // } else {
                //     $history->previous = $lastDocument->More_Info_hfr_by . ' , ' . $lastDocument->More_Info_hfr_on;
                // }
                // $history->current = $capa->More_Info_hfr_by . ' , ' . $capa->More_Info_hfr_on;
                // if (is_null($lastDocument->More_Info_hfr_by) || $lastDocument->More_Info_hfr_by === '') {
                //     $history->action_name = 'New';
                // } else {
                //     $history->action_name ="Not Applicable";
                // }
                $history->save();

                $list = Helpers::getHodUserList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                           try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "More Information Required",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                        }
                    // }
                }

                $root->update();

                toastr()->success('Document Sent');
                return back();
            }
            if ($root->stage == 7) {
                $root->stage = "6";
                $root->status = "Final QA/CQA Review";

                $root->qA_review_complete_by = Auth::user()->name;
                $root->qA_review_complete_on = Carbon::now()->format('d-M-Y');
                $root->qA_review_complete_comment = $request->comment;
                $history = new RootAuditTrial();
                $history->root_id = $id;
                $history->previous = "Not Applicable";
                $history->activity_type = 'Not Applicable';
                // $history->previous = $lastDocument->qA_review_complete_by;
                $history->current = "Not Applicable";
                $history->comment = $request->comment;
                $history->action  = "More Information Required";
                $history->user_id = Auth::user()->id;
                $history->user_name = Auth::user()->name;
                $history->user_role = \Helpers::getRoleName(Auth::user()->role);
                $history->origin_state = $lastDocument->status;
                $history->change_to =   "Final QA/CQA Review";
                $history->change_from = $lastDocument->status;
                $history->action_name = "Not Applicable";
                $history->stage = 'Final QA/CQA Review';
                // if (is_null($lastDocument->qA_review_complete_by) || $lastDocument->qA_review_complete_by === '') {
                //     $history->previous = "";
                // } else {
                //     $history->previous = $lastDocument->qA_review_complete_by . ' , ' . $lastDocument->qA_review_complete_on;
                // }
                // $history->current = $capa->qA_review_complete_by . ' , ' . $capa->qA_review_complete_on;
                // if (is_null($lastDocument->qA_review_complete_by) || $lastDocument->qA_review_complete_by === '') {
                //     $history->action_name = 'New';
                // } else {
                //     $history->action_name ="Not Applicable";
                // }
                $history->save();

                $list = Helpers::getQAUserList($root->division_id);
                foreach ($list as $u) {
             
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                           try {
                            $data = [
                                'data' => $root,
                                'site' => "RCA",
                                'history' => "More Information Required",
                                'process' => 'Root Cause Analysis',
                                'comment' => $request->comment,
                                'user'=> Auth::user()->name
                            ];

                            SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                        } catch (\Exception $e) {
                            \Log::error('Mail Error: ' . $e->getMessage());
                        }
                        }
                    // }
                }

                $list = Helpers::getCQAUsersList($root->division_id);
                foreach ($list as $u) {
                    // if($u->q_m_s_divisions_id == $changeControl->division_id){
                        $email = Helpers::getUserEmail($u->user_id);
                            if ($email !== null) {
                           try {
                                $data = [
                                    'data' => $root,
                                    'site' => "RCA",
                                    'history' => "More Information Required",
                                    'process' => 'Root Cause Analysis',
                                    'comment' => $request->comment,
                                    'user'=> Auth::user()->name
                                ];

                                SendMail::dispatch($data, $email, $root, 'Root Cause Analysis');

                            } catch (\Exception $e) {
                                \Log::error('Mail Error: ' . $e->getMessage());
                            }   
                        }
                    // }
                }

                $root->update();

                toastr()->success('Document Sent');
                return back();
            }
        } else {
            toastr()->error('E-signature Not match');
            return back();
        }
    }


    public function rootAuditTrial($id)
    {
        $audit = RootAuditTrial::where('root_id', $id)->orderByDESC('id')->paginate(5);
        $today = Carbon::now()->format('d-m-y');
        $document = RootCauseAnalysis::where('id', $id)->first();
        $document->initiator = User::where('id', $document->initiator_id)->value('name');

        return view("frontend.root-cause-analysis.new_root_AuditTrail", compact('audit', 'document', 'today'));
    }

    public function auditDetailsroot($id)
    {

        $detail = RootAuditTrial::find($id);

        $detail_data = RootAuditTrial::where('activity_type', $detail->activity_type)->where('root_id', $detail->root_id)->latest()->get();

        $doc = RootCauseAnalysis::where('id', $detail->root_id)->first();

        $doc->origiator_name = User::find($doc->initiator_id);
        return view("frontend.root-cause-analysis.root-audit-trial-inner", compact('detail', 'doc', 'detail_data'));
    }

    public static function singleReport($id)
    {
        $data = RootCauseAnalysis::find($id);
        if (!empty($data)) {
            $data->originator_id = User::where('id', $data->initiator_id)->value('name');
            $investigation_teamIdsArray = explode(',', $data->investigation_team);
            $investigation_teamNames = User::whereIn('id', $investigation_teamIdsArray)->pluck('name')->toArray();
            $investigation_teamNamesString = implode(', ', $investigation_teamNames);
            $selectedMethodologies = explode(',', $data->root_cause_methodology);



            $pdf = App::make('dompdf.wrapper');
            $time = Carbon::now();
            $pdf = PDF::loadview('frontend.root-cause-analysis.singleReport', compact('data','investigation_teamNamesString','selectedMethodologies'))
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                ]);
            $pdf->setPaper('A4');
            $pdf->render();
            $canvas = $pdf->getDomPDF()->getCanvas();
            $height = $canvas->get_height();
            $width = $canvas->get_width();
            $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
                $text = "$pageNumber of $pageCount";
                $font = $fontMetrics->getFont('sans-serif');
                $size = 9;
                $width = $fontMetrics->getTextWidth($text, $font, $size);

                $canvas->text(($canvas->get_width() - $width - 110), ($canvas->get_height() - 763), $text, $font, $size);
            });
            // $canvas->page_script('$pdf->set_opacity(0.1,"Multiply");');
            // $canvas->page_text($width / 4, $height / 2, $data->status, null, 25, [0, 0, 0], 2, 6, -20);
            return $pdf->stream('Root-cause' . $id . '.pdf');
        }
    }

    public static function familyReport($id)
    {
        $data = RootCauseAnalysis::find($id);
        if (!empty($data)) {
            $data->originator_id = User::where('id', $data->initiator_id)->value('name');
            $investigation_teamIdsArray = explode(',', $data->investigation_team);
            $investigation_teamNames = User::whereIn('id', $investigation_teamIdsArray)->pluck('name')->toArray();
            $investigation_teamNamesString = implode(', ', $investigation_teamNames);
            $selectedMethodologies = explode(',', $data->root_cause_methodology);

            $parentId = $id;


            $Extension = extension_new::where('parent_id', $parentId)
                        ->where('parent_type', 'RCA')
                        ->get();      // COLLECTION

            $countExtensions = $Extension->count();     // ✔ No error
            $extension = $Extension->first();           // ✔ No error

            $capa_Data = Capa::where('parent_id', $parentId)->get();

            foreach ($capa_Data as $capa) {

                $capa->Product_Details = CapaGrid::where('capa_id', $capa->id)
                    ->where('type', "Product_Details")
                    ->first();

                $capa->Instruments_Details = CapaGrid::where('capa_id', $capa->id)
                    ->where('type', "Instruments_Details")
                    ->first();

                $capa->Material_Details = CapaGrid::where('capa_id', $capa->id)
                    ->where('type', "Material_Details")
                    ->first();

                $capa->originator = User::where('id', $capa->initiator_id)->value('name');

                if (!empty($capa->capa_team)) {
                    $capa_teamIdsArray = explode(',', $capa->capa_team);
                    $capa_teamNames = User::whereIn('id', $capa_teamIdsArray)
                        ->pluck('name')
                        ->toArray();

                    $capa->capa_teamNamesString = implode(', ', $capa_teamNames);
                } else {
                    $capa->capa_teamNamesString = null;
                }
            }

            $ActionItem = ActionItem::where('parent_id', $parentId)
                ->where('parent_type', 'RCA')
                ->get();



            $pdf = App::make('dompdf.wrapper');
            $time = Carbon::now();
            $pdf = PDF::loadview('frontend.root-cause-analysis.root_family_report', compact('data','investigation_teamNamesString','selectedMethodologies','Extension','capa_Data','ActionItem'))
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                ]);
            $pdf->setPaper('A4');
            $pdf->render();
            $canvas = $pdf->getDomPDF()->getCanvas();
            $height = $canvas->get_height();
            $width = $canvas->get_width();
            $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
                $text = "$pageNumber of $pageCount";
                $font = $fontMetrics->getFont('sans-serif');
                $size = 9;
                $width = $fontMetrics->getTextWidth($text, $font, $size);

                $canvas->text(($canvas->get_width() - $width - 110), ($canvas->get_height() - 763), $text, $font, $size);
            });
            // $canvas->page_script('$pdf->set_opacity(0.1,"Multiply");');
            // $canvas->page_text($width / 4, $height / 2, $data->status, null, 25, [0, 0, 0], 2, 6, -20);
            return $pdf->stream('Root-cause' . $id . '.pdf');
        }
    }

    public function child_r_c_a(Request $request, $id)
    {
        $parent_id = $id;
        $parent_initiator_id = RootCauseAnalysis::where('id', $id)->value('initiator_id');
        $parent_division_id = RootCauseAnalysis::where('id', $id)->value('division_id');

        $parent_type = "RCA";
        // $record_number = ((RecordNumber::first()->value('counter')) + 1);
        // $record_number = str_pad($record_number, 4, '0', STR_PAD_LEFT);
         $lastAuditrecord = ActionItem::orderBy('record', 'desc')->first();
         $record = $lastAuditrecord ? $lastAuditrecord->record + 1 : 1;
        $currentDate = Carbon::now();
        $parent_intiation_date = $currentDate;
        $formattedDate = $currentDate->addDays(30);
        $due_date = $formattedDate->format('d-M-Y');
        $old_record = RootCauseAnalysis::select('id', 'division_id', 'record')->get();
        $p_record = RootCauseAnalysis::find($id);
        $data1 = RootCauseAnalysis::select('id', 'division_id', 'record', 'due_date')->where('id', $id)->first();
        $data_record = Helpers::getDivisionName($data1->division_id) . '/' . 'RCA' . '/' . date('Y') . '/' . str_pad($data1->record, 4, '0', STR_PAD_LEFT);
        $parent_record = $data_record;
        $data = new \stdClass();   // Create an empty object
        $data->due_date = $p_record->due_date;  // Assuming $p_record has a due_date field
        $data_record = Helpers::getDivisionName($p_record->division_id ) . '/' . 'RCA' .'/' . date('Y') .'/' . str_pad($p_record->record, 4, '0', STR_PAD_LEFT);
        return view('frontend.action-item.action-item', compact('parent_intiation_date','parent_division_id', 'parent_initiator_id', 'parent_record', 'record', 'due_date', 'parent_id', 'parent_type', 'old_record', 'data_record', 'data'));
    }

    public function RCAChildRoot(Request $request, $id)
    {
        $cc = RootCauseAnalysis::find($id);
        $cft = [];
        $parent_id = $id;
        $parent_type = "RCA";
        $old_record = Capa::select('id', 'division_id', 'record')->get();
        $parent_record =  ((RecordNumber::first()->value('counter')) + 1);
        $parent_record = str_pad($parent_record, 4, '0', STR_PAD_LEFT);
        $currentDate = Carbon::now();
        $parent_intiation_date = Capa::where('id', $id)->value('intiation_date');
        $parent_division_id = RootCauseAnalysis::where('id', $id)->value('division_id');
        $parent_due_date=RootCauseAnalysis::where('id', $id)->value('due_date');
        $parent_initiator_id = $id;


        $formattedDate = $currentDate->addDays(30);
        $due_date = $formattedDate->format('d-M-Y');
        $oocOpen = OpenStage::find(1);
        if (!empty($oocOpen->cft)) $cft = explode(',', $oocOpen->cft);


        if ($request->revision == "capa-child") {
            $cc->originator = User::where('id', $cc->initiator_id)->value('name');
             $lastAuditrecord = Capa::orderBy('record', 'desc')->first();
            $record = $lastAuditrecord ? $lastAuditrecord->record + 1 : 1;
            $record_number= $record;
            $old_records = $old_record;
            $relatedRecords = Helpers::getAllRelatedRecords();
            $Capachild = RootCauseAnalysis::find($id);
            $reference_record = Helpers::getDivisionName($Capachild->division_id ) . '/' . 'RCA' .'/' . date('Y') .'/' . str_pad($Capachild->record, 4, '0', STR_PAD_LEFT);       
            return view('frontend.forms.capa', compact('due_date', 'parent_id', 'parent_type', 'old_records', 'cft', 'relatedRecords','reference_record','record_number'));
        }

        if ($request->revision == "Action-Item") {
            $cc->originator = User::where('id', $cc->initiator_id)->value('name');
            $lastAuditrecord = ActionItem::orderBy('record', 'desc')->first();
            $record = $lastAuditrecord ? $lastAuditrecord->record + 1 : 1;
            $p_record = RootCauseAnalysis::find($id);
            $data = new \stdClass();   // Create an empty object
            $data->due_date = $p_record->due_date;  // Assuming $p_record has a due_date field
            $parent_record = Helpers::getDivisionName($p_record->division_id ) . '/' . 'RCA' .'/' . date('Y') .'/' . str_pad($p_record->record, 4, '0', STR_PAD_LEFT);    
            // $parent_record =  ((RecordNumber::first()->value('counter')) + 1);
            // $parent_record = str_pad($parent_record, 4, '0', STR_PAD_LEFT);

            $pre = [
                    'DEV' => \App\Models\Deviation::class,
                'AP' => \App\Models\AuditProgram::class,
                'AI' => \App\Models\ActionItem::class,
                'Exte' => \App\Models\extension_new::class,
                'Resam' => \App\Models\Resampling::class,
                'Obse' => \App\Models\Observation::class,
                'RCA' => \App\Models\RootCauseAnalysis::class,
                'RA' => \App\Models\RiskAssessment::class,
                'MR' => \App\Models\ManagementReview::class,
                'EA' => \App\Models\Auditee::class,
                'IA' => \App\Models\InternalAudit::class,
                'CAPA' => \App\Models\Capa::class,
                'CC' => \App\Models\CC::class,
                'ND' => \App\Models\Document::class,
                'Lab' => \App\Models\LabIncident::class,
                'EC' => \App\Models\EffectivenessCheck::class,
                'OOSChe' => \App\Models\OOS::class,
                'OOT' => \App\Models\OOT::class,
                'OOC' => \App\Models\OutOfCalibration::class,
                'MC' => \App\Models\MarketComplaint::class,
                'NC' => \App\Models\NonConformance::class,
                'Incident' => \App\Models\Incident::class,
                'FI' => \App\Models\FailureInvestigation::class,
                'ERRATA' => \App\Models\errata::class,
                'OOSMicr' => \App\Models\OOS_micro::class,
                // Add other models as necessary...
                ];

                // Create an empty collection to store the related records
                $relatedRecords = collect();

                // Loop through each model and get the records, adding the process name to each record
                foreach ($pre as $processName => $modelClass) {
                $records = $modelClass::all()->map(function ($record) use ($processName) {
                    $record->process_name = $processName; // Attach the process name to each record
                    return $record;
                });

                // Merge the records into the collection
                $relatedRecords = $relatedRecords->merge($records);
                }
            return view('frontend.action-item.action-item', compact('parent_division_id','due_date', 'parent_id', 'parent_type', 'parent_intiation_date', 'parent_record', 'parent_initiator_id','record', 'data','relatedRecords'));
        }

        if ($request->revision == "extension") {
            $cc->originator = User::where('id', $cc->initiator_id)->value('name');
            $relatedRecords = Helpers::getAllRelatedRecords();
            $p_record=RootCauseAnalysis::find($id);
            $extension_record = Helpers::getDivisionName($p_record->division_id ) . '/' . 'RCA' .'/' . date('Y') .'/' . str_pad($p_record->record, 4, '0', STR_PAD_LEFT);
            $count = Helpers::getChildData($id, $parent_type);
            $countData = $count + 1; 
             $lastAuditrecord = extension_new::orderBy('record', 'desc')->first();
            $record = $lastAuditrecord ? $lastAuditrecord->record + 1 : 1;

            $lastrecord_number = extension_new::orderBy('record_number', 'desc')->first();
            $record_number = $lastrecord_number ? $lastrecord_number->record_number + 1 : 1;

             if ($request->revision == "extension"){
            $lastExtension = extension_new::where('parent_id', $id)
                                ->where('parent_type', 'RCA')
                                ->orderByDesc('id')
                                ->first();
                    
                            if (!$lastExtension) {
                                $extensionCount = 1;
                            } else {
                                if (in_array($lastExtension->status, ['Closed - Done', 'Closed - Reject','Closed Cancelled'])) {
                                    $extensionCount = $lastExtension->count + 1;
                                } else {
                                    return redirect()->back()->with('error', $lastExtension->count . 'st extension not complete.');
                                }
                            }

                        }  
           
            return view('frontend.extension.extension_new', compact('parent_type', 'parent_id', 'record_number','extension_record','parent_initiator_id', 'parent_intiation_date', 'parent_division_id', 'parent_record', 'cc','relatedRecords','countData','parent_due_date','record'));
        }
    }


     public function summery_pdf($id)
    {

        $data = RootCauseAnalysis::find($id);

        if (!$data) {
            abort(404, 'Root Cause Analysis record not found.');
        }

        $data->originator = User::where('id', $data->initiator_id)
            ->value('name') ?? 'N/A';

        $actionItems = ActionItem::where('parent_id', $data->id)
            ->where('parent_type', 'RCA')
            ->orderBy('id', 'asc')
            ->get();


        $actionItems->transform(function ($actionItem) {

            $actionItem->task_description =
                $actionItem->short_description
                ?? $actionItem->action_item
                ?? $actionItem->proposed_action
                ?? $actionItem->description
                ?? $actionItem->task
                ?? 'N/A';

            $assignedUserId =
                $actionItem->assign_to
                ?? $actionItem->assigned_to
                ?? $actionItem->assignee_id
                ?? $actionItem->responsible_person
                ?? null;

            if ($assignedUserId) {
                $assignedUserIds = is_array($assignedUserId)
                    ? $assignedUserId
                    : array_filter(explode(',', $assignedUserId));

                $actionItem->assigned_to_name = User::whereIn('id', $assignedUserIds)
                    ->pluck('name')
                    ->implode(', ');
            } else {
                $actionItem->assigned_to_name = 'N/A';
            }

            $dueDate =
                $actionItem->due_date
                ?? $actionItem->target_completion_date
                ?? $actionItem->completion_date
                ?? $actionItem->target_date
                ?? null;

            $actionItem->formatted_due_date = $dueDate
                ? Carbon::parse($dueDate)->format('d-M-Y')
                : 'N/A';


            $acknowledgeUserId =
                $actionItem->acknowledge_by
                ?? $actionItem->acknowledged_by
                ?? $actionItem->ack_by
                ?? null;

            if (!$acknowledgeUserId && Schema::hasTable('stage_manages')) {

                $query = DB::table('stage_manages');

                if (Schema::hasColumn('stage_manages', 'record_id')) {
                    $query->where('record_id', $actionItem->id);
                } elseif (Schema::hasColumn('stage_manages', 'action_item_id')) {
                    $query->where('action_item_id', $actionItem->id);
                }

                if (Schema::hasColumn('stage_manages', 'record_type')) {
                    $query->whereIn('record_type', [
                        'Action Item',
                        'ActionItem',
                        'Action_Item',
                        'AI'
                    ]);
                }

                if (Schema::hasColumn('stage_manages', 'activity_type')) {
                    $query->where('activity_type', 'like', '%Acknowledg%');
                } elseif (Schema::hasColumn('stage_manages', 'action')) {
                    $query->where('action', 'like', '%Acknowledg%');
                } elseif (Schema::hasColumn('stage_manages', 'activity')) {
                    $query->where('activity', 'like', '%Acknowledg%');
                }

                if (Schema::hasColumn('stage_manages', 'created_at')) {
                    $query->orderByDesc('created_at');
                } else {
                    $query->orderByDesc('id');
                }

                $acknowledgeActivity = $query->first();

                if ($acknowledgeActivity) {
                    $acknowledgeUserId =
                        $acknowledgeActivity->user_id
                        ?? $acknowledgeActivity->created_by
                        ?? $acknowledgeActivity->updated_by
                        ?? null;
                }
            }

            $actionItem->acknowledge_by_name = $acknowledgeUserId
                ? User::where('id', $acknowledgeUserId)->value('name')
                : 'N/A';

            return $actionItem;
        });

        /*
        |--------------------------------------------------------------------------
        | PDF Generate
        |--------------------------------------------------------------------------
        */
        $time = Carbon::now();

        $pdf = PDF::loadView(
            'frontend.root-cause-analysis.summary_pdf',
            compact(
                'data',
                'actionItems',
                'time'
            )
        )->setOptions([
            'defaultFont' => 'sans-serif',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'isPhpEnabled' => true,
        ]);

        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        /*
        |--------------------------------------------------------------------------
        | Page Number
        |--------------------------------------------------------------------------
        */
        $canvas = $pdf->getDomPDF()->getCanvas();

        $canvas->page_script(function (
            $pageNumber,
            $pageCount,
            $canvas,
            $fontMetrics
        ) {
            $text = $pageNumber . ' of ' . $pageCount;
            $font = $fontMetrics->getFont('sans-serif');
            $size = 9;

            $textWidth = $fontMetrics->getTextWidth(
                $text,
                $font,
                $size
            );

            $canvas->text(
                $canvas->get_width() - $textWidth - 35,
                $canvas->get_height() - 25,
                $text,
                $font,
                $size
            );
        });

        return $pdf->stream(
            'RCA_Action_Item_Summary_' . $data->id . '.pdf'
        );
    }
    public static function auditReport($id)
    {
        $doc = RootCauseAnalysis::find($id);
        if (!empty($doc)) {
            $doc->originator_id = User::where('id', $doc->initiator_id)->value('name');
            $data = RootAuditTrial::where('root_id', $id)->get();
            $pdf = App::make('dompdf.wrapper');
            $time = Carbon::now();
            $pdf = PDF::loadview('frontend.root-cause-analysis.auditReport', compact('data', 'doc'))
                ->setOptions([
                    'defaultFont' => 'sans-serif',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                ]);
            $pdf->setPaper('A4');
            $pdf->render();
            $canvas = $pdf->getDomPDF()->getCanvas();
            $height = $canvas->get_height();
            $width = $canvas->get_width();
            $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
                $text = " $pageNumber of $pageCount";
                $font = $fontMetrics->getFont('sans-serif', 'normal');
                $size = 9;
                $width = $fontMetrics->getTextWidth($text, $font, $size);

                $canvas->text(($canvas->get_width() - $width - 110), ($canvas->get_height() - 26), $text, $font, $size);
            });
            return $pdf->stream('Root-Audit' . $id . '.pdf');
        }
    }
}









