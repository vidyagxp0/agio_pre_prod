<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Vidyagxp - Software</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">
</head>

 <style>
      

    @page {
         margin: 160px 35px 100px; /* top header, side margin, bottom footer */
     }
    body {
        font-family: 'Roboto', sans-serif;
        margin: 0;
        padding: 0;
        font-size: 11px;
        line-height: 1.4;
        color: #000;
        margin-top: 10px;
        margin-bottom: -60px; 
    }

    header, footer {
        position: fixed;
        left: 0;
        right: 0;
        /* padding: 20px 35px; */
        font-size: 12px;
        box-sizing: border-box;
    }

    header {
        top: -140px;
        border-bottom: none;
    }

    footer {
        bottom: 0;
        bottom: -100px;
        border-top: none;
    }

    .logo img {
        display: block;
        margin-left: auto;
    }
    /* To remove borders from content part only */
    .content-area table {
        border: none !important;
    }

    .inner-block {
        /* padding: 20px 35px;  */
        box-sizing: border-box;
    }
    
    .block {
        margin-bottom: 25px;
    }

    .block-head {
        font-size: 13px;
        font-weight: bold;
        border-bottom: 2px solid #387478;
        color: #387478;
        margin-bottom: 10px;
        padding-bottom: 5px;
    }

    .table_bg {
        background-color: #387478;
        color: #111;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 12px;
    }

    th, td {
        padding: 6px 10px;
        font-size: 10.5px;
        border: 1px solid #ccc;
        text-align: left;
        vertical-align: top;
    }

    th {
        background-color: #f2f2f2;
        font-weight: 600;
    }

    .section-gap {
        margin-top: 20px;
    }

    .no-border th, .no-border td {
        border: none !important;
    }

    /* .w-5 { width: 5%; } */
    .w-5 { width: 6%; }
    .w-8 { width: 8%; }
    .w-10 { width: 10%; }
    .w-20 { width: 20%; }
    .w-30 { width: 30%; }
    .w-50 { width: 50%; }
    .w-70 { width: 70%; }
    .w-80 { width: 80%; }
    .w-100 { width: 100%; }
    .text-center { text-align: center; }
    .border-table {
        overflow-x: auto;
    }
    table th, table td {
        word-wrap: break-word;
    }


        .head-number {
            font-weight: bold;
            font-size: 13px;
            padding-left: 10px;
        }

        .div-data {
            font-size: 13px;
            padding-left: 10px;
            margin-bottom: 10px;
        }



                .why-why-chart-container {
                width: 100%;
                padding: 10px;
                background: #fff;
                border-radius: 5px;
            }

            .block-head {
                font-size: 18px;
                font-weight: bold;
                margin-bottom: 10px;
            }

            .table {
                width: 100%;
                border-collapse: collapse;
            }

            .table th, .table td {
                padding: 10px;
                border: 1px solid #ddd;
            }

            .problem-statement th {
                background: #f4bb22;
                width: 150px;
            }

            .why-label {
                color: #393cd4;
                width: 150px;
            }

            .answer-label {
                color: #393cd4;
                width: 150px;
            }

            .root-cause th {
                background: #0080006b;
                width: 150px;
            }

            .text-muted {
                color: gray;
            }
    </style>
<style>
    .change-grid {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .change-grid th,
    .change-grid td {
        border: 1px solid #ccc;
        padding: 8px;
        font-size: 11px;
        vertical-align: top;
        text-align: left;
        word-break: break-word;
        overflow-wrap: break-word;
        line-height: 0.8;
    }

    .change-grid th {
        background: #f2f2f2;
        font-weight: bold;
    }

    .change-grid .sr-no {
        width: 8%;
    }

    .change-grid .text-col {
        width: 30.66%;
    }

    .pdf-text {
        white-space: pre-line;
    }
     .report-title {
            margin-bottom: 15px;
            padding: 8px;
            border: 1px solid #000;
            text-align: center;
            font-size: 15px;
            font-weight: bold;
        }

        .record-table,
        .action-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .record-table {
            margin-bottom: 15px;
        }

        .record-table th,
        .record-table td {
            padding: 6px;
            border: 1px solid #000;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .record-table th {
            width: 22%;
            background: #f2f2f2;
            text-align: left;
        }

      
        .section-heading {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .action-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 8px;
        }

        .action-table th,
        .action-table td {
            border: 1px solid #333;
            padding: 5px 4px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .action-table th {
            background: #e5e5e5;
            font-weight: bold;
            text-align: left;
            vertical-align: middle;
        }

        .action-table .center {
            text-align: center;
            vertical-align: middle;
        }

        /* Sr. No. */
        .sr-column {
            width: 4%;
            text-align: center;
        }

        /* Action Item No. */
        .action-no-column {
            width: 9%;
        }

        /* Proposed Action / Task */
        .task-column {
            width: 19%;
        }

        /* Assigned To */
        .assigned-column {
            width: 8%;
        }

        /* Due Date */
        .due-date-column {
            width: 7%;
        }

        /* Acknowledged By */
        .acknowledge-column {
            width: 8%;
        }

        /* Action Taken / Completion Details */
        .completion-details-column {
            width: 19%;
        }

        /* Completed By */
        .completed-by-column {
            width: 8%;
        }

        /* Completion Date */
        .completion-date-column {
            width: 8%;
        }

        /* Final Status */
        .status-column {
            width: 7%;
        }

        .no-record {
            text-align: center;
            padding: 10px;
            font-weight: bold;
        }


        .generated-date {
            margin-top: 10px;
            text-align: right;
            font-size: 9px;
        }
</style>
<body>

    <header>
        <table>
            <tr>
                <td class="w-70" style="text-align: center; vertical-align: middle;">
                    <div style="font-size: 18px; font-weight: 800; display: inline-block;">
                    Change Control Summary Report
                    </div>
                </td>
                <td class="w-30">
                    <div class="logo" style="text-align: center;">
                        <img src="https://agio.mydemosoftware.com/user/images/agio-removebg-preview.png"
                        style="max-height: 55px; max-width: 40px;">
                    </div>
                </td>
            </tr>
        </table>
        <table>
            <tr>
                <td class="w-30">
                    <strong>Record No.</strong> {{ str_pad($data->record, 4, '0', STR_PAD_LEFT) }}
                </td>
                <td class="w-40">
                    {{ Helpers::getDivisionName($data->division_id) }}/CC/{{ Helpers::year($data->created_at) }}/{{ $data->record ? str_pad($data->record, 4, '0', STR_PAD_LEFT) : '' }}
                </td>
                <td class="w-30">
                    <strong>Page No.</strong>
                </td>
            </tr>
        </table>
    </header>

    <div class="inner-block">
        <div class="content-table">

        <div class="section-heading">
            Proposed Action Item Summary
        </div>

        <table class="action-table">
            <thead>
                <tr>
                    <th class="sr-column">
                        Sr.<br>No.
                    </th>

                    <th class="action-no-column">
                        Action Item<br>No.
                    </th>

                    <th class="task-column">
                        Proposed Action / Task
                    </th>

                    <th class="assigned-column">
                        Assigned To
                    </th>

                    <th class="due-date-column">
                        Due Date
                    </th>

                    <th class="acknowledge-column">
                        Acknowledged<br>By
                    </th>

                    <th class="completion-details-column">
                        Action Taken / Completion<br>Details
                    </th>

                    <th class="completed-by-column">
                        Completed<br>By
                    </th>

                    <th class="completion-date-column">
                        Completion<br>Date
                    </th>

                    <th class="status-column">
                        Final<br>Status
                    </th>
                </tr>
            </thead>

            <tbody>

                @forelse ($actionItems as $key => $actionItem)

                    <tr>

                        <td class="sr-column center">
                            {{ $key + 1 }}
                        </td>


                        {{-- Action Item No. --}}
                        <td class="action-no-column">
                              {{ Helpers::divisionNameForQMS($actionItem->division_id) }}/AI/{{ Helpers::year($actionItem->created_at) }}/{{ str_pad($actionItem->record, 4, '0', STR_PAD_LEFT) ?? 'N/A' }}
                        </td>


                        {{-- Proposed Action / Task --}}
                        <td class="task-column">
                            {!! $actionItem->task_description ?? 'N/A' !!}
                        </td>


                        {{-- Assigned To --}}
                        <td class="assigned-column">
                            {{ $actionItem->assigned_to_name ?? 'N/A' }}
                        </td>


                        {{-- Due Date --}}
                        <td class="due-date-column center">
                            {{ $actionItem->formatted_due_date ?? 'N/A' }}
                        </td>


                        {{-- Acknowledged By --}}
                        <td class="acknowledge-column">
                            {{ $actionItem->acknowledge_by_name ?? 'N/A' }}
                        </td>


                        {{-- Action Taken / Completion Details --}}
                        <td class="completion-details-column">
                            {!! $actionItem->completion_details ?? 'N/A' !!}
                        </td>


                        {{-- Completed By --}}
                        <td class="completed-by-column">
                            {{ $actionItem->completed_by_name ?? 'N/A' }}
                        </td>


                        {{-- Completion Date --}}
                        <td class="completion-date-column center">
                            {{ $actionItem->formatted_completion_date ?? 'N/A' }}
                        </td>


                        {{-- Final Status --}}
                        <td class="status-column">
                            {{ $actionItem->final_status ?? 'N/A' }}
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="10" class="no-record">
                            No Action Item has been created from this Change Control.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>


        </div>
    </div>

    <footer>
        <table>
            <tr>
                <td class="w-30">
                    <strong>Printed On :</strong> {{ date('d-M-Y') }}
                </td>
                <td class="w-40">
                    <strong>Printed By :</strong> {{ Auth::user()->name }}
                </td>
                <td class="w-30">
                    <strong>Page :</strong> 1 of 1
                </td>
            </tr>
        </table>
    </footer>

</body>

</html>
