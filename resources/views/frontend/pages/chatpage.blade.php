@extends('frontend.layout.master')

<style>
    /* .add-topup-btnn{
        display:none !important;

    } */
     .btn-new {

       width: 13% !important;
   }
   @media (max-width: 767.98px) {
        .btn-new {
            font-size: 12px !important;
            width: 42% !important;
        }
    }
    .rounded {
        border: 1px solid #e4e5e6;
        border-radius: 10px !important;
    }

    .attachment-icon {
        cursor: pointer;
    }

    .attachment-icon i {
        padding: 10px;
        color: #aaa;
    }

    .attachment-icon:hover i {
        color: #333;
    }

    .chat-message-right {
        max-width: 70% !important;
    }

    .chat-message-left {
        max-width: 70% !important;
    }

    .chat-message-left {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .message-user-left-img {
        display: flex;
        gap: 10px;
        justify-content: start;
        align-items: center;
    }

    .message-user-left-img img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .message-user-left-text {
        position: relative;
        padding: 15px 25px;
        background-color: #ffffff;
        border-radius: 15px;
        color: #000000;
        max-width: 250px;
    }

     .message-user-left-text::before {
        content: '';
        position: absolute;
        top: -26px;
        left: 15px;
        border-right: 15px solid transparent;
        border-top: 15px solid transparent;
        border-left: 0px solid transparent;
        border-bottom: 15px solid #ffffff;
    }

    .chat-messages.p-4 {
        background : #ececec;
    }

     .chat-message.chat-message-right {
        display: flex;
        flex-direction: column;
        align-items: end;
        gap: 15px;
    }

     .message-user-right {
    display: flex;
    flex-direction: column;
    align-items: end;
    gap: 15px;
}

    .message-user-right-img {
        display: flex;
        gap: 10px;
        justify-content: end;
        align-items: center;
    }

     .message-user-right-img img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .message-user-right-text {
        position: relative;
        padding: 15px 25px;
        background-color: #c5e2e8;
        border-radius: 15px;
        color: #000000;
        width: 250px;
    }

     .message-user-right-text::before {
        content: '';
        position: absolute;
        top: -26px;
        right: 15px;
        border-right: 0px solid transparent;
        border-top: 15px solid transparent;
        border-left: 15px solid transparent;
        border-bottom: 15px solid #c5e2e8;
    }

    .bg-msg {
    background: #207678c4 !important;
    }

       #test{
        font-size: 18px;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        border: none;
        background-color: #207678;
        color: #ffffff;
        cursor: pointer;
    }


 .btn-new {

        width: 10% !important;
    }
    @media (max-width: 767.98px) {
    .chat-messages {
        padding-bottom: 120px;
    }

    .card .py-2 {
        display: block !important;
    }

    #timerContainer {
        display: block !important;
        text-align: center;
    }

    .input-group {
        padding: 10px;
    }

    .rounded-circle {
        width: 30px;
        height: 30px;
    }

    .flex-grow-1 strong {
        font-size: 14px;
    }

    .fa-paperclip, .fa-face-smile {
        font-size: 14px;
    }

    #remainingTime {
        font-size: 14px;
    }

    #endChat {
        font-size: 12px;
        padding: 5px 10px;
    }


    .btn-new {
        font-size: 12px !important;
        width: 42% !important;
    }
}


/* Additional Styles */

/* Scrollbar styling for the chat container */
.chat-messages {
    overflow-y: auto;
    max-height: 400px;
}

.chat-messages::-webkit-scrollbar {
    width: 8px;
}

.chat-messages::-webkit-scrollbar-thumb {
    background-color: #ccc;
    border-radius: 4px;
}

.chat-messages::-webkit-scrollbar-thumb:hover {
    background-color: #aaa;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .chat-message-left, .chat-message-right {
        max-width: 90%;
    }

    .message-user-left-text, .message-user-right-text {
        max-width: 100%;
    }

    .chat-messages {
        max-height: 300px;
    }
}

/* Smooth scrolling for new messages */
.chat-messages {
    scroll-behavior: smooth;
}

/* Add a subtle shadow to message bubbles for depth */
.message-user-left-text, .message-user-right-text {
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

/* Transition for hover effects on attachment icon */
.attachment-icon i {
    transition: color 0.2s ease;
}

/* Button hover enhancements */
.btn-chat:hover {
    background-color: #007bff;
    color: white;
    transition: background-color 0.3s ease;
}

/* Subtle hover effect for images */
.message-user-left-img img, .message-user-right-img img {
    transition: transform 0.3s ease;
}

.message-user-left-img img:hover, .message-user-right-img img:hover {
    transform: scale(1.1);
}

.chat-messages {
    height: 57vh !important;
    max-height: 57vh !important;
}

.chat-upload-preview {
    position: relative;
    display: inline-block;
    border-radius: 10px;
    overflow: hidden;
    max-width: 240px;
}

.chat-upload-preview img {
    display: block;
    max-height: 220px;
    width: auto;
    filter: brightness(0.55);
}

.chat-upload-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.35);
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    gap: 6px;
}

.chat-upload-spinner {
    width: 34px;
    height: 34px;
    border: 3px solid rgba(255, 255, 255, 0.35);
    border-top-color: #25d366;
    border-radius: 50%;
    animation: chatUploadSpin 0.8s linear infinite;
}

@keyframes chatUploadSpin {
    to {
        transform: rotate(360deg);
    }
}

/* Dark Mode Obsidian & Gold Chat Theme (WCAG >= 4.5:1) */
body.home-dark-mode main.content {
    background: transparent !important;
    padding-bottom: 32px;
}

body.home-dark-mode main.content h1.h3 {
    color: #ffd700 !important;
    font-weight: 700;
}

body.home-dark-mode main.content .card {
    background: #181512 !important;
    border: 1px solid rgba(251, 191, 36, 0.25) !important;
    border-radius: 16px !important;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.55) !important;
}

body.home-dark-mode main.content .card > .row > div > .border-bottom {
    background: #1f1a16 !important;
    border-bottom: 1px solid rgba(251, 191, 36, 0.22) !important;
    color: #f8fafc !important;
}

body.home-dark-mode main.content .card .flex-grow-1 strong {
    color: #ffd700 !important;
    font-size: 16px;
}

body.home-dark-mode #timerContainer,
body.home-dark-mode #timerContainer .text-muted {
    color: #cbd5e1 !important;
}

body.home-dark-mode #remainingTime {
    color: #fbbf24 !important;
    font-weight: 700;
}

body.home-dark-mode #addTopupLink {
    background: #262018 !important;
    color: #ffd700 !important;
    border: 1px solid rgba(251, 191, 36, 0.45) !important;
    border-radius: 8px;
    font-weight: 600;
}

body.home-dark-mode #addTopupLink:hover {
    background: #ffd700 !important;
    color: #0e0c0c !important;
}

body.home-dark-mode #endChat {
    background: #dc2626 !important;
    color: #ffffff !important;
    border: 1px solid #ef4444 !important;
    border-radius: 8px !important;
    padding: 5px 14px !important;
    font-weight: 600 !important;
}

body.home-dark-mode #endChat:hover {
    background: #b91c1c !important;
}

body.home-dark-mode .chat-messages.p-4 {
    background: #120f0d !important;
}

body.home-dark-mode .chat-messages::-webkit-scrollbar-thumb {
    background-color: rgba(251, 191, 36, 0.35);
}

body.home-dark-mode .message-user-left-img strong,
body.home-dark-mode .message-user-right-img strong {
    color: #ffd700 !important;
    font-size: 13px;
}

body.home-dark-mode .message-user-left-img small,
body.home-dark-mode .message-user-right-img small {
    color: #94a3b8 !important;
}

body.home-dark-mode .message-user-left-text {
    background-color: #221d18 !important;
    color: #f8fafc !important;
    border: 1px solid rgba(251, 191, 36, 0.22);
    max-width: 320px;
    word-break: break-word;
}

body.home-dark-mode .message-user-left-text::before {
    border-bottom-color: #221d18 !important;
}

body.home-dark-mode .message-user-right-text {
    background-color: #1f2d30 !important;
    color: #f8fafc !important;
    border: 1px solid rgba(56, 189, 248, 0.28);
    width: auto !important;
    max-width: 320px;
    word-break: break-word;
}

body.home-dark-mode .message-user-right-text::before {
    border-bottom-color: #1f2d30 !important;
}

body.home-dark-mode .message-user-left-text a,
body.home-dark-mode .message-user-right-text a {
    color: #ffd700 !important;
    text-decoration: underline;
}

body.home-dark-mode .chat-message-center .bg-pink {
    background: #2a1818 !important;
    background-color: #2a1818 !important;
    color: #fca5a5 !important;
    border-color: rgba(248, 113, 113, 0.45) !important;
}

body.home-dark-mode main.content .card .border-top {
    background: #1f1a16 !important;
    border-top: 1px solid rgba(251, 191, 36, 0.22) !important;
}

body.home-dark-mode .attachment-icon i {
    color: #cbd5e1 !important;
}

body.home-dark-mode .attachment-icon:hover i {
    color: #ffd700 !important;
}

body.home-dark-mode main.content #fileDisplay {
    background: #120f0d !important;
    color: #f8fafc !important;
    border: 1px solid rgba(251, 191, 36, 0.3) !important;
    border-radius: 10px !important;
    margin-right: 8px;
}

body.home-dark-mode main.content #fileDisplay::placeholder {
    color: #94a3b8 !important;
}

body.home-dark-mode main.content #sendButton {
    background: #ffd700 !important;
    color: #0e0c0c !important;
    border: 1px solid #ffd700 !important;
    border-radius: 10px !important;
    font-weight: 700 !important;
    padding: 0 20px;
}

body.home-dark-mode main.content #sendButton:hover {
    background: #ffea70 !important;
}

body.home-dark-mode #intake .modal-content,
body.home-dark-mode #intake .modal-body .bg-white,
body.home-dark-mode #confirmationModal .modal-content,
body.home-dark-mode #insufficientTopUpModal .modal-content {
    background: #181512 !important;
    color: #f8fafc !important;
    border: 1px solid rgba(251, 191, 36, 0.28);
}

body.home-dark-mode #intake .modal-title,
body.home-dark-mode #confirmationModal .modal-title {
    color: #ffd700 !important;
}

body.home-dark-mode #intake label {
    color: #e2e8f0 !important;
}

.chat-bubble-row {
    display: flex;
    align-items: center;
    gap: 6px;
    max-width: 100%;
}

.chat-message-right .chat-bubble-row {
    justify-content: flex-end;
}

.chat-bubble-row .message-user-left-text,
.chat-bubble-row .message-user-right-text {
    max-width: calc(100% - 34px);
}

.chat-reply-trigger {
    border: none;
    background: rgba(32, 118, 120, 0.12);
    color: #207678;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    opacity: 0.65;
    transition: opacity 0.15s ease, background-color 0.15s ease, transform 0.15s ease;
    flex-shrink: 0;
    font-size: 12px;
}

.chat-message:hover .chat-reply-trigger,
.chat-reply-trigger:hover {
    opacity: 1;
    background: rgba(32, 118, 120, 0.22);
    transform: scale(1.06);
}

.chat-quoted-box {
    border-left: 3px solid #207678;
    background: rgba(0, 0, 0, 0.06);
    padding: 6px 10px;
    border-radius: 6px;
    margin-bottom: 8px;
    cursor: pointer;
    font-size: 12px;
    line-height: 1.35;
    text-align: left;
}

.chat-quoted-sender {
    font-weight: 700;
    color: #207678;
    margin-bottom: 2px;
    font-size: 11px;
}

.chat-quoted-text {
    color: #444;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    word-break: break-word;
}

.reply-preview-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: #f4f8f8;
    border-left: 4px solid #207678;
    border-radius: 8px;
    padding: 8px 12px;
    margin-bottom: 10px;
}

.reply-preview-content {
    min-width: 0;
    flex: 1;
}

.reply-preview-sender {
    font-size: 12px;
    font-weight: 700;
    color: #207678;
}

.reply-preview-text {
    font-size: 13px;
    color: #555;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.reply-preview-thumb {
    width: 36px;
    height: 36px;
    object-fit: cover;
    border-radius: 6px;
    flex-shrink: 0;
}

.reply-preview-close {
    border: none;
    background: transparent;
    color: #666;
    font-size: 18px;
    line-height: 1;
    cursor: pointer;
    padding: 4px 6px;
}

.chat-highlight-flash {
    animation: chatHighlightPulse 1.6s ease;
}

@keyframes chatHighlightPulse {
    0% { background-color: rgba(32, 118, 120, 0.25); border-radius: 12px; }
    100% { background-color: transparent; }
}

body.home-dark-mode .chat-reply-trigger {
    background: rgba(255, 215, 0, 0.16);
    color: #ffd700;
}

body.home-dark-mode .chat-quoted-box {
    border-left-color: #ffd700;
    background: rgba(255, 255, 255, 0.08);
}

body.home-dark-mode .chat-quoted-sender,
body.home-dark-mode .reply-preview-sender {
    color: #ffd700;
}

body.home-dark-mode .chat-quoted-text,
body.home-dark-mode .reply-preview-text {
    color: #e2e8f0;
}

body.home-dark-mode .reply-preview-bar {
    background: #24201c;
    border-left-color: #ffd700;
}

body.home-dark-mode .reply-preview-close {
    color: #cbd5e1;
}

</style>

@section('content')
    @if (authcheck())
        @php
            $userId = authcheck()['id'];
            $astrologerId = request()->query('astrologerId');
            $chatId = request()->query('chatId');

            $astrologerUserId = DB::table('astrologers')
            ->where('id', $astrologerId)
            ->value('userId');

            $keywords = DB::table('block-keywords')->get(['type','pattern']);


        @endphp
    @endif


            {{-- Intake Form  chat --}}
            <div class="modal fade  mt-2 mt-md-5 " id="intake" tabindex="-1" role="dialog"
            aria-labelledby="myLargeModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
            <div class="modal-dialog modal-md modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">

                        <h4 class="modal-title font-weight-bold">
                            Intake Form
                        </h4>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body pt-0 pb-0">
                        <div class="bg-white body">
                            <div class="row ">

                                <div class="col-lg-12 col-12 ">
                                    <div class="mb-3 ">

                                        <form class="px-3 font-14" method="post" id="intakeForm">


                                                  <input type="hidden" name="astrologerId" value="{{ $astrologerId }}">
                                                   @if (authcheck())
                                                  <input type="hidden" name="userId" value="{{ authcheck()['id'] }}">
                                                  @endif
                                                        <div class="col-12 py-3">
                                                            <div class="form-group mb-0">
                                                                <label>Select Time You want to chat<span
                                                                        class="color-red">*</span></label><br>
                                                                <div class="btn-group-toggle" data-toggle="buttons">
                                                                     <label class="btn btn-info btn-sm">
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration180" value="180"> 3 mins
                                                                    </label>
                                                                    <label class="btn btn-info btn-sm active">
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration300" value="300" checked> 5 mins
                                                                    </label>
                                                                    <label class="btn btn-info btn-sm">
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration600" value="600"> 10 mins
                                                                    </label>
                                                                    <label class="btn btn-info btn-sm">
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration900" value="900"> 15 mins
                                                                    </label>
                                                                    <label class="btn btn-info btn-sm">
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration1200" value="1200"> 20 mins
                                                                    </label>
                                                                    <label class="btn btn-info btn-sm">
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration1500" value="1500"> 25 mins
                                                                    </label>
                                                                    <label class="btn btn-info btn-sm mt-2">
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration1800" value="1800"> 30 mins
                                                                    </label>
                                                                     <label class="btn btn-info btn-sm mt-2">
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration3600" value="3600"> 1 hour
                                                                    </label>
                                                                       <label class="btn btn-info btn-sm mt-2" >
                                                                        <input type="radio" name="chat_duration"
                                                                            id="chat_duration7200" value="7200"> 2 hour
                                                                    </label>

                                                                </div>
                                                            </div>
                                                        </div>

                                            </div>

                                            <div class="col-12 col-md-12 py-3">
                                                <div class="row">

                                                    <div class="col-12 pt-md-3 text-center mt-2">
                                                        <button class="font-weight-bold ml-0 w-100 btn btn-chat"
                                                            id="loaderintakeBtn" type="button" style="display:none;"
                                                            disabled>
                                                            <span class="spinner-border spinner-border-sm" role="status"
                                                                aria-hidden="true"></span> Loading...
                                                        </button>
                                                        <button type="submit"
                                                            class="btn btn-block btn-chat px-4 px-md-5 mb-2"
                                                            id="intakeBtn" style="transition: background-color 0.3s;" onmouseover="this.style.backgroundColor='#ffd700e0';"onmouseout="this.style.backgroundColor='';" >Continue Chat</button>
                                                    </div>
                                                </div>
                                            </div>

                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    <div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
        <div class="container">
            <div class="row afterLoginDisplay">
                <div class="col-md-12 d-flex align-items-center">

                    <span style="text-transform: capitalize; ">


                        <span class="text-white breadcrumbs">
                            <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                                <i class="fa fa-home font-18"></i>
                            </a>
                            <i class="fa fa-chevron-right"></i> <span
                                class="breadcrumbtext">Chat</span>

                        </span>

                    </span>

                </div>
            </div>
        </div>
    </div>

    <main class="content">
        <div class="container p-0">

            <h1 class="h3 mb-3 mt-4 ml-4">Chat</h1>

            <div class="card ">
                <div class="row g-0">

                    <div class="col-12 col-lg-12 col-xl-12">

                        <div class="py-2 px-4 border-bottom d-none d-lg-block">
                            <div class="d-flex align-items-center py-1">
                                <div class="position-relative">
                                    @if($getAstrologer['recordList'][0]['profileImage'])
                                    <img width="40" height="40" class="rounded-circle mr-1" src="{{ Str::startsWith($getAstrologer['recordList'][0]['profileImage'], ['http://','https://']) ? $getAstrologer['recordList'][0]['profileImage'] : $getAstrologer['recordList'][0]['profileImage'] }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Astro Image" />
                                    @else
                                    <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}"
                                        class="rounded-circle mr-1" alt="Sharon Lessman" width="40" height="40">
                                    @endif
                                </div>
                                <div class="flex-grow-1 pl-3">
                                    <strong>{{ $getAstrologer['recordList'][0]['name'] }}</strong>
                                    {{-- <div class="text-muted small"><i>100 seconds</i></div> --}}
                                </div>
                                <a
                                data-toggle="modal"
                                data-target="#intake"
                                class="btn btn-report mr-3 mb-2 add-topup-btnn"
                                id="addTopupLink">
                                Add Topup
                              </a>
                                <div id="timerContainer">
                                    <div class="text-muted small">Remaining : <span id="remainingTime"
                                            class="color-red">{{ $chatrequest->chat_duration }} seconds &nbsp;</span><span>
                                            <form id="endChatForm" class="d-inline-block">
                                                <input type="hidden" name="chatId" value="{{ $chatId }}">
                                                <input type="hidden" name="totalMin" id="totalMin" value="">
                                                <button class="btn view-more" id="endChat">End</button>
                                            </form>

                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <div class="position-relative">
                            <div class="chat-messages p-4">
                            </div>

                            <div class="flex-grow-0 py-3 px-4 border-top">
                                <div id="replyPreviewBar" class="reply-preview-bar">
                                    <img id="replyPreviewThumb" class="reply-preview-thumb d-none" alt="Reply preview">
                                    <div class="reply-preview-content">
                                        <div id="replyPreviewSender" class="reply-preview-sender"></div>
                                        <div id="replyPreviewText" class="reply-preview-text"></div>
                                    </div>
                                    <button type="button" id="cancelReplyBtn" class="reply-preview-close" title="Cancel reply">&times;</button>
                                </div>
                                <div class="input-group">
                                    <div class="input-group-append">
                                        <label for="fileInput" class="attachment-icon">
                                            <input type="file" id="fileInput" class="d-none"> <!-- Hidden file input -->
                                            <i class="fas fa-paperclip"></i> <!-- Attachment icon -->
                                        </label>
                                    </div>
                                    <input type="text" id="fileDisplay"  class="form-control" placeholder="Enter your message..">
                                    <button class="btn btn-chat" id="sendButton">Send</button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
    </main>

    <!-- Confirmation Modal -->
<div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Confirmation</h5>
                <button type="button" class="close" id="closeModal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to leave? Your chat will be ended.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelLeave">No</button>
                <button type="button" class="btn btn-danger" id="confirmLeave">Yes</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="insufficientTopUpModal" tabindex="-1" aria-labelledby="insufficientTopUpModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title text-danger" id="insufficientTopUpModalLabel">Update Top Up</h5>
         <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>

      <div class="modal-body text-center">
        <p>Your current session will be expire soon. Please Top Up Now.</p>
      </div>

      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        <button
          type="button"
          class="btn btn-warning text-white"
          data-dismiss="modal"
          data-toggle="modal"
          data-target="#intake"
          style="transition: background-color 0.3s;"
          onmouseover="this.style.backgroundColor='#ffd700e0';"
          onmouseout="this.style.backgroundColor='';"
        >
          Top Up Now
        </button>
        </div>

    </div>
  </div>
</div>


@endsection


@section('scripts')
    <script>
        document.getElementById('fileInput').addEventListener('change', function() {
            const fileInput = this;
            const fileName = fileInput.files[0] ? fileInput.files[0].name : 'No file chosen';
            document.getElementById('fileDisplay').value = fileName;
        });

        var userId = "{{ $userId }}";
        var astrologerId = "{{ $astrologerId }}";
        var astrologerUserId = "{{$astrologerUserId}}";

        var patterns = {!! json_encode($keywords) !!};
        console.log("Raw Keywords:", patterns);  // Check the raw data in the console

        // Function to decode and parse patterns
        function decodeAndParsePatterns(patterns) {
            // Ensure that the patterns is an array of objects and process accordingly
            try {
                patterns.forEach(item => {
                    if (item.type === 'offensive-word' && item.pattern) {
                        try {
                            // If the pattern is a stringified array, parse it into an actual array
                            item.pattern = JSON.parse(item.pattern);
                             console.error('item.pattern:', item.pattern);
                        } catch (e) {
                            console.error('Error parsing offensive word pattern:', e);
                            item.pattern = []; // Set it to an empty array if parsing fails
                        }
                    }
                });

                return patterns;
            } catch (error) {
                console.error("Error in decodeAndParsePatterns:", error);
                return []; // Return an empty array if an error occurs
            }
        }

        // Decode and parse the patterns
        const parsedPatterns = decodeAndParsePatterns(patterns);
        console.log("Parsed Patterns:", parsedPatterns);  // Check the final parsed patterns

        let sensitiveWordsCount = 0;
        var defaulter = 0;

        // Function to mask sensitive words
        function maskSensitiveWord(word, type) {
            if (type === 'email') {
                const parts = word.split('@');
                const localPart = parts[0];
                const domainPart = parts[1];

                const maskedLocalPart = localPart.length > 2
                ? localPart.charAt(0) + '*'.repeat(localPart.length - 2) + localPart.slice(-1)
                : localPart; // If it's too short, don't mask
                return maskedLocalPart + '@' + domainPart;
            }

            if (type === 'phone') {
                return word.length > 2
                ? word.charAt(0) + '*'.repeat(word.length - 2) + word.charAt(word.length - 1)
                : word; // If it's too short, don't mask
            }

            if (type === 'url') {
                // Mask URL (e.g., https://www.******.com)
                const urlParts = word.split('://');
                return urlParts[0] + '://*****.com';
            }

            if (type === 'offensive-word') {
                // Mask offensive words
                const firstChar = word.charAt(0);
                const lastChar = word.charAt(word.length - 1);
                const masked = firstChar + '*'.repeat(word.length - 2) + lastChar;
                return masked;
            }

            return word; // Return word unchanged if no pattern matches
        }

        // Function to process the message and mask sensitive words
        function processMessage(message) {
            let maskedMessage = message;
            sensitiveWordsCount = 0; // Reset the count at the start of each message processing

            // Check and mask all sensitive words based on patterns
            parsedPatterns.forEach((pattern) => {
                // Handle 'phone' and 'email' types when pattern is "true"
                if (pattern.pattern === 'true') {
                    // Phone regex pattern
                    if (pattern.type === 'phone') {
                        const phoneRegex = /\b(\+91|91)?\d{10}\b/g;
                        const matches = message.match(phoneRegex);
                        if (matches) {
                            defaulter = 1;
                            sensitiveWordsCount += matches.length;
                            matches.forEach((match) => {
                                const maskedWord = maskSensitiveWord(match, 'phone');
                                maskedMessage = maskedMessage.replace(match, maskedWord);
                            });
                        }
                    }

                    // Email regex pattern
                    if (pattern.type === 'email') {
                        const emailRegex = /\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/g;
                        const matches = message.match(emailRegex);
                        if (matches) {
                            defaulter = 1;
                            sensitiveWordsCount += matches.length;
                            matches.forEach((match) => {
                                const maskedWord = maskSensitiveWord(match, 'email');
                                maskedMessage = maskedMessage.replace(match, maskedWord);
                            });
                        }
                    }
                }

                // Offensive word pattern, if it is an array
                if (pattern.type === 'offensive-word' && Array.isArray(pattern.pattern)) {
                    const offensiveWordsRegex = new RegExp(`\\b(${pattern.pattern.join('|')})\\b`, 'gi');
                    const matches = message.match(offensiveWordsRegex);
                    if (matches) {
                        defaulter = 1;
                        sensitiveWordsCount += matches.length;
                        matches.forEach((match) => {
                            const maskedWord = maskSensitiveWord(match, 'offensive-word');
                            maskedMessage = maskedMessage.replace(match, maskedWord);
                        });
                    }
                }
            });

            return maskedMessage;
        }

// ----------------------------------------end-defaulter---------------------------



        const firestore = firebase.firestore();

        // Initialize Firebase updatechat document with initial duration
        const db = firebase.firestore();
        db.collection('updatechat').doc("{{ $chatId }}").set({
            duration: {{ $chatrequest->chat_duration }}
        }, { merge: true });

        let activeReplyTarget = null;
        const chatMessageStore = new Map();

        function escapeChatHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function setReplyTargetById(msgId) {
            const payload = chatMessageStore.get(String(msgId));
            if (!payload) return;
            activeReplyTarget = payload;
            $('#replyPreviewSender').text('Replying to ' + (payload.senderName || 'Message'));
            const previewText = payload.message
                ? payload.message
                : (payload.attachment ? (isImage(payload.attachment) ? 'Photo' : 'Attachment') : 'Message');
            $('#replyPreviewText').text(previewText);
            if (payload.attachment && isImage(payload.attachment)) {
                $('#replyPreviewThumb').attr('src', payload.attachment).removeClass('d-none');
            } else {
                $('#replyPreviewThumb').addClass('d-none').attr('src', '');
            }
            $('#replyPreviewBar').css('display', 'flex');
            $('#fileDisplay').focus();
        }

        function cancelReplyTarget() {
            activeReplyTarget = null;
            $('#replyPreviewBar').hide();
            $('#replyPreviewSender').text('');
            $('#replyPreviewText').text('');
            $('#replyPreviewThumb').addClass('d-none').attr('src', '');
        }

        function scrollToQuotedMessage(targetId) {
            if (!targetId) return;
            const el = document.getElementById('msg-' + targetId);
            if (!el) return;
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.classList.remove('chat-highlight-flash');
            void el.offsetWidth;
            el.classList.add('chat-highlight-flash');
        }

        // Function to send a message
        function sendMessage(senderId, receiverId, message, isEndMessage, attachementPath, replyData = null) {
            const chatRef = firestore.collection('chats').doc(`${receiverId}_${senderId}`).collection('userschat').doc(
                receiverId).collection('messages');
            const timestamp = new Date();
            // Generate a unique ID for the message
            const messageId = chatRef.doc().id;

            const mobileReplyText = replyData
                ? (replyData.message || (replyData.attachment ? (isImage(replyData.attachment) ? 'Photo' : 'Attachment') : null))
                : null;

            return chatRef.doc(messageId).set({
                    id: null,
                    createdAt: timestamp,
                    invitationAcceptDecline: null,
                    isDelete: false,
                    isEndMessage: isEndMessage,
                    isRead: false,
                    messageId: messageId,
                    reqAcceptDecline: null,
                    status: null,
                    updatedAt: timestamp,
                    url: null,
                    userId1: senderId,
                    userId2: receiverId,
                    message: message,
                    attachementPath: attachementPath, // Pass attachementPath to the message object
                    replymsg: mobileReplyText,
                    replyToId: replyData ? replyData.id : null,
                    replyToSender: replyData ? replyData.senderName : null,
                    replyToSenderId: replyData ? String(replyData.senderId) : null,
                    replyToMessage: replyData ? (replyData.message || null) : null,
                    replyToAttachment: replyData ? (replyData.attachment || null) : null,
                })
                .then(() => {
                    // console.log("Message sent with ID: ", messageId);
                })
                .catch((error) => {
                    console.error("Error sending message: ", error);
                });
        }


        $(document).on('keydown', '#fileDisplay', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    $('#sendButton').click();
                }
        });

        $(document).ready(function() {
            $(document).on('click', '#cancelReplyBtn', function() {
                cancelReplyTarget();
            });

            $(document).on('click', '.chat-reply-trigger', function(e) {
                e.stopPropagation();
                setReplyTargetById($(this).attr('data-reply-id'));
            });

            $(document).on('dblclick', '.message-user-left-text, .message-user-right-text', function() {
                const msgId = $(this).closest('.chat-message').attr('data-message-id');
                if (msgId) setReplyTargetById(msgId);
            });

            $(document).on('click', '.chat-quoted-box', function() {
                scrollToQuotedMessage($(this).attr('data-quote-target'));
            });

            $(document).on('click', '#sendButton', function() {
                // ---------------------store-defaulter-message------------------------------------------------
                const originalMessage = $('#fileDisplay').val();  // Get the original message
                const processedMessage = processMessage(originalMessage);  // Process to mask sensitive words
                $('#fileDisplay').val(processedMessage);

                if(defaulter == 1){
                    $.ajax({
                        url: "{{ url('/store-defaulter-message') }}",
                        type: 'POST',
                        data: {
                            message: originalMessage,
                            userId: userId,
                            type: 'user',
                            sender_type: 'user',
                            sender_id: userId,
                            receiver_type: 'astrologer',
                            receiver_id: astrologerUserId,
                            _token: '{{ csrf_token() }}'  // CSRF token for Laravel (or your backend framework)
                        },
                        success: function(response) {
                            defaulter = 0;
                            toastr.warning(response.message);

                        },
                        error: function(xhr, status, error) {
                            alert('Error sending message: ' + error);
                        }
                    });

                }else{
                    defaulter = 0;

                }
            // --------------------end-defaulter-message-store----------------------------------------------

                const sendBtn = $('#sendButton');
                if (sendBtn.data('uploading')) {
                    return;
                }

                const messageInput = $(this).closest('.input-group').find('.form-control');
                const message = messageInput.val() ? messageInput.val().trim() : '';
                const fileInput = $(this).closest('.input-group').find('#fileInput')[0];
                const file = fileInput.files[0]; // Get the selected file

                if (message !== '' || file) {
                    const replySnapshot = activeReplyTarget ? { ...activeReplyTarget } : null;
                    if (file) {
                        // Clear inputs immediately so repeated clicks cannot duplicate the upload
                        messageInput.val('');
                        fileInput.value = '';
                        cancelReplyTarget();
                        sendBtn.data('uploading', true).prop('disabled', true)
                            .html('<span class="spinner-border spinner-border-sm mr-1"></span>Sending...');

                        const pendingId = 'pending-upload-' + Date.now();
                        const isImageFile = file.type && file.type.startsWith('image/');
                        const previewUrl = isImageFile ? URL.createObjectURL(file) : null;
                        const chatMessagesContainer = document.querySelector('.chat-messages');
                        const pendingEl = document.createElement('div');
                        pendingEl.id = pendingId;
                        pendingEl.className = 'chat-message chat-message-right';
                        pendingEl.innerHTML = `
                            <div class="message-user-right-img">
                                <strong>You</strong>
                                <small>Sending...</small>
                            </div>
                            <div class="message-user-right-text">
                                ${isImageFile
                                    ? `<div class="chat-upload-preview">
                                            <img src="${previewUrl}" alt="Uploading">
                                            <div class="chat-upload-overlay">
                                                <div class="chat-upload-spinner"></div>
                                                <span class="upload-pct">0%</span>
                                            </div>
                                       </div>`
                                    : `<div class="d-flex align-items-center" style="gap:8px;">
                                            <span class="spinner-border spinner-border-sm"></span>
                                            <span>Uploading ${file.name} (<span class="upload-pct">0%</span>)</span>
                                       </div>`}
                            </div>`;
                        chatMessagesContainer.appendChild(pendingEl);
                        scrollToBottom();

                        const storageRef = firebase.storage().ref();
                        const fileName = `${astrologerId}_${userId}/${Date.now()}_${file.name}`;
                        const fileRef = storageRef.child(fileName);
                        const uploadTask = fileRef.put(file);

                        uploadTask.on(
                            'state_changed',
                            (snapshot) => {
                                const pct = snapshot.totalBytes > 0
                                    ? Math.round((snapshot.bytesTransferred / snapshot.totalBytes) * 100)
                                    : 0;
                                const pctEl = pendingEl.querySelector('.upload-pct');
                                if (pctEl) pctEl.textContent = pct + '%';
                            },
                            (error) => {
                                console.error('Error uploading file:', error);
                                if (previewUrl) URL.revokeObjectURL(previewUrl);
                                pendingEl.remove();
                                sendBtn.data('uploading', false).prop('disabled', false).text('Send');
                                toastr.error('File upload failed. Please try again.');
                            },
                            () => {
                                uploadTask.snapshot.ref.getDownloadURL().then((downloadURL) => {
                                    Promise.resolve(sendMessage(userId, astrologerId, null, false, downloadURL, replySnapshot))
                                        .finally(() => {
                                            if (previewUrl) URL.revokeObjectURL(previewUrl);
                                            pendingEl.remove();
                                            sendBtn.data('uploading', false).prop('disabled', false).text('Send');
                                            scrollToBottom();
                                        });
                                }).catch((error) => {
                                    console.error('Error getting download URL:', error);
                                    if (previewUrl) URL.revokeObjectURL(previewUrl);
                                    pendingEl.remove();
                                    sendBtn.data('uploading', false).prop('disabled', false).text('Send');
                                    toastr.error('Failed to send attachment.');
                                });
                            }
                        );
                    } else {
                        // If no file, simply send the message
                        cancelReplyTarget();
                        sendMessage(userId, astrologerId, message, false,
                            '', replySnapshot); // Pass empty string as attachment path
                        messageInput.val('');
                    }
                } else {
                    toastr.error('Message and file are empty');
                }
            });
        });


        let chatOpenedTime = Date.now();

        function fetchAndRenderMessages(receiverId, senderId) {
            const senderChatRef = firestore.collection('chats').doc(`${receiverId}_${senderId}`).collection('userschat')
                .doc(receiverId).collection('messages');

            senderChatRef.orderBy('createdAt', 'asc').onSnapshot(snapshot => {
                snapshot.docChanges().forEach(change => {
                    const message = change.doc.data();
                    if (change.type === 'added') {

                        renderMessage(message, receiverId, change.doc.id);
                        scrollToBottom();

                        if (message.createdAt && message.createdAt.toMillis() > chatOpenedTime) {
                            if (message.isEndMessage) {
                                clearInterval(timerInterval);
                                endChat();
                            }
                        }
                    }

                });
            });
        }

        function scrollToBottom() {
            const chatMessagesContainer = document.querySelector('.chat-messages');
            chatMessagesContainer.scrollTop = chatMessagesContainer.scrollHeight;
        }

        function extractReplyInfo(message) {
            if (!message || typeof message !== 'object') return null;
            const nested = (message.replyTo && typeof message.replyTo === 'object')
                ? message.replyTo
                : ((message.reply && typeof message.reply === 'object') ? message.reply : null);
            const rawQuotedMsg = message.replyToMessage
                ?? message.replyMessage
                ?? message.replyMsg
                ?? message.replymsg
                ?? message.quotedMessage
                ?? (nested ? (nested.message ?? nested.text ?? null) : null);
            const quotedMsg = (rawQuotedMsg !== null && rawQuotedMsg !== undefined && String(rawQuotedMsg).trim() !== '')
                ? String(rawQuotedMsg)
                : '';
            const quotedAtt = message.replyToAttachment ?? message.replyAttachment ?? message.replyAttachementPath ?? (nested ? (nested.attachment ?? nested.attachementPath ?? null) : null);
            const quotedId = message.replyToId ?? message.replyMessageId ?? message.replyId ?? (nested ? (nested.id ?? nested.messageId ?? null) : null);
            const quotedSender = message.replyToSender ?? message.replySender ?? message.replySenderName ?? (nested ? (nested.senderName ?? nested.sender ?? null) : null);

            if (!quotedMsg && !quotedAtt && !quotedId) return null;
            return {
                id: quotedId || '',
                senderName: quotedSender || 'Reply',
                message: quotedMsg,
                attachment: quotedAtt || '',
            };
        }

        function renderQuotedBlock(replyInfo) {
            if (!replyInfo) return '';
            const label = replyInfo.message
                ? escapeChatHtml(replyInfo.message)
                : (replyInfo.attachment ? (isImage(replyInfo.attachment) ? 'Photo' : 'Attachment') : 'Message');
            return `
                <div class="chat-quoted-box" data-quote-target="${escapeChatHtml(replyInfo.id)}" title="Jump to original message">
                    <div class="chat-quoted-sender">${escapeChatHtml(replyInfo.senderName)}</div>
                    <div class="chat-quoted-text">${label}</div>
                </div>`;
        }

        function renderMessage(message, receiverId, docId = '') {
            const chatMessagesContainer = document.querySelector('.chat-messages');
            const isScrolledToBottom = chatMessagesContainer.scrollHeight - chatMessagesContainer.clientHeight <=
                chatMessagesContainer.scrollTop + 1;

            const msgId = String(message.messageId || docId || ('msg-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7)));
            const messageElement = document.createElement('div');
            messageElement.classList.add('chat-message');
            messageElement.id = 'msg-' + msgId;
            messageElement.setAttribute('data-message-id', msgId);

            const timestamp = (message.createdAt && typeof message.createdAt.toDate === 'function')
                ? message.createdAt.toDate()
                : new Date();
            const formattedTime = timestamp.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit'
            });

            var newupdateTime = new Date("{{ $chatrequest->updated_at }}").toLocaleString('en-US', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            });
            var newtimestamp = timestamp.toLocaleString('en-US', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            });
            @php $fallbackChatAvatar = asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png'); @endphp
            var fallbackAvatar = "{{ $fallbackChatAvatar }}";
            @if($getAstrologer['recordList'][0]['profileImage'])
                var astroprofile = "{{ asset($getAstrologer['recordList'][0]['profileImage']) }}";
            @else
                var astroprofile = fallbackAvatar;
            @endif

            @if(authcheck()['profile'])
            var userprofile="{{ asset(authcheck()['profile']) }}";
            @else
            var userprofile = fallbackAvatar;
            @endif

            const astroDisplayName = @json($getAstrologer['recordList'][0]['name'] ?? 'Astrologer');
            const isFromAstrologer = String(message.userId1) === String(receiverId);
            const senderDisplayName = isFromAstrologer ? (astroDisplayName || 'Astrologer') : 'You';

            if (!message.isEndMessage) {
                chatMessageStore.set(msgId, {
                    id: msgId,
                    senderName: senderDisplayName,
                    senderId: message.userId1 ?? '',
                    message: message.message || '',
                    attachment: message.attachementPath || '',
                });
            }

            const replyInfo = extractReplyInfo(message);
            const quotedHtml = renderQuotedBlock(replyInfo);
            const replyBtnHtml = `<button type="button" class="chat-reply-trigger" data-reply-id="${escapeChatHtml(msgId)}" title="Reply to this message"><i class="fas fa-reply"></i></button>`;

            if (message.isEndMessage == true) {
    messageElement.innerHTML = `
        <div class="chat-message chat-message-center d-flex m-3" style="justify-content: center;">
            <div class="color-red bg-pink rounded-pill border py-1 px-3 mr-3 mb-2 text-center" style="width: 60%;">
                ${convertToLink(message.message)}
            </div>
        </div>`;
            } else if (isFromAstrologer) {
                // Message sent by the receiver, render on the left side
                messageElement.classList.add('chat-message-left');
                messageElement.innerHTML = `
                    <div  class="message-user-left-img">
                        <img src="${astroprofile}" onerror="this.onerror=null;this.src='${fallbackAvatar}';" class="rounded-circle mr-1" alt="Sender" width="40" height="40">
                        <strong>${escapeChatHtml(astroDisplayName || 'Astrologer')}</strong>
                            <small>${formattedTime}</small>
                    </div>
                    <div class="chat-bubble-row">
                        <div class="message-user-left-text">
                            ${quotedHtml}
                            ${message.attachementPath ? renderAttachment(message.attachementPath) : `<strong>${convertToLink(message.message)}</strong>`}
                        </div>
                        ${replyBtnHtml}
                    </div>`;
            } else {
                // Message sent by the sender, render on the right side
                messageElement.classList.add('chat-message-right');
                messageElement.innerHTML = `
                    <div class="message-user-right-img ">
                        <strong>You</strong>
                          <small>${formattedTime}</small>
                        <img src="${userprofile}" onerror="this.onerror=null;this.src='${fallbackAvatar}';" class="rounded-circle mr-1" alt="You" width="40" height="40">
                    </div>
                    <div class="chat-bubble-row">
                        ${replyBtnHtml}
                        <div class="message-user-right-text">
                            ${quotedHtml}
                            ${message.attachementPath ? renderAttachment(message.attachementPath) : `<strong>${convertToLink(message.message)}</strong>`}
                        </div>
                    </div>`;
            }
            if (message.isEndMessage == true && (newtimestamp >= newupdateTime)) {
                clearInterval(timerInterval);
                // endChat();
                // window.location.href = "{{ route('front.home') }}"; // Reload the page
            }


            chatMessagesContainer.appendChild(messageElement);

            if (isScrolledToBottom) {
                chatMessagesContainer.scrollTop = chatMessagesContainer.scrollHeight;
            }
        }


         function convertToLink(message) {
            if (!message) return '';
            const safeMsg = escapeChatHtml(message);
            const urlPattern = /(https?:\/\/[^\s<]+)/g;
            return safeMsg.replace(urlPattern, '<a href="$1" target="_blank">$1</a>');
        }


        function renderAttachment(attachementPath) {
            if (!attachementPath) return ''; // No attachment provided

            // Remove query parameters from the URL
            const filePathWithoutParams = attachementPath.split('?')[0];

            // Extract the file extension
            const fileExtension = filePathWithoutParams.split('.').pop().toLowerCase();

            // List of image file extensions
            const imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

            // If the file is an image, render it as an image
            if (imageExtensions.includes(fileExtension)) {
                return `<img src="${attachementPath}" style="max-height:250px;" alt="Attachment" class="img-fluid">`;
            }

            // Define icons for different file types
            const fileIcons = {
                pdf: 'fa-file-pdf',
                xlsx: 'fa-file-excel',
                xls: 'fa-file-excel',
                docx: 'fa-file-word',
                doc: 'fa-file-word',
                txt: 'fa-file-alt',
                csv: 'fa-file-csv',
                zip: 'fa-file-archive',
                // Add more file types as needed
            };

            // Default icon for unknown file types
            const defaultIcon = 'fa-file';

            // Get the appropriate icon for the file type
            const fileIcon = fileIcons[fileExtension] || defaultIcon;

            // Render the file attachment with an icon and download link
            return `
                <div class="file-attachment" style="cursor: pointer;" onclick="downloadFile('${attachementPath}')">
                    <i class="fas ${fileIcon}"></i>
                    <p class="mt-2">Attachment</p>
                </div>`;
        }
        // Function to check if a URL points to an image
        function isImage(url) {
            return /\.(jpeg|jpg|gif|png)$/i.test(url);
        }


        document.addEventListener('DOMContentLoaded', function() {
            fetchAndRenderMessages(astrologerId, userId);
        });


        function downloadFile(url) {
            window.open(url, '_blank');

        }
    </script>


    <script>
        let timerInterval;
        var chatDuration;
        var serverTime;
        var remainingTime;
        let chatEnded = false;

        // Update the timer UI
        function updateTimer() {
            if(chatEnded)
                return false;

            let minutes = Math.floor(remainingTime / 60);
            let seconds = remainingTime % 60;
            let formattedTime = (minutes < 10 ? '0' : '') + minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
            document.getElementById('remainingTime').innerHTML = formattedTime + '&nbsp;&nbsp;&nbsp;';

        }

        // Function to end chat
        function endChat() {
            if (chatEnded) {
                return;
            }
            chatEnded = true;

            @php
                use Symfony\Component\HttpFoundation\Session\Session;
                $session = new Session();
                $token = $session->get('token');
            @endphp

            var formData = $('#endChatForm').serialize();

            $.ajax({
                url: "{{ route('api.endChatRequest', ['token' => $token]) }}",
                type: 'POST',
                data: formData,
                success: function(response) {
                    toastr.success('Chat Ended Successfully');
                    sendMessage(userId, astrologerId, "{{ authcheck()['name'] }} -> Chat Ended", true, null);
                    window.location.href = "{{ route('front.home') }}";
                },
                error: function(xhr, status, error) {
                    toastr.error(xhr.responseText);
                }
            });
        }

        $(document).ready(function() {
            let updateTime = new Date(String("{{ $chatrequest->updated_at }}").replace(' ', 'T')).getTime();
            chatDuration = parseInt("{{ $chatrequest->chat_duration }}", 10) || 0;
            serverTime = Date.now();
            remainingTime = chatDuration;
            updateTimer();

            // Fetch server time and then start the timer
            $.get("{{ route('front.getDateTime') }}", function(response) {
                serverTime = new Date(String(response).trim().replace(' ', 'T')).getTime();

                // Calculate elapsed time and remaining time
                let elapsedTime = Math.floor((serverTime - updateTime) / 1000);
                remainingTime = chatDuration - Math.max(0, elapsedTime);

                // Ensure remainingTime is not negative
                if (remainingTime < 0 || isNaN(remainingTime)) {
                    remainingTime = 0;
                }

                updateTimer();
                startTimer();

            }).fail(function() {
                console.error("Error fetching server time");
                startTimer();
            });

            function syncDurationFromServer() {
                $.post("{{ route('api.getcurrentDuration', ['chatId' => $chatId]) }}", function(resp) {
                    if (resp && resp.chatDuration) {
                        var newDur = parseInt(resp.chatDuration, 10);
                        if (!isNaN(newDur) && newDur > chatDuration) {
                            remainingTime += (newDur - chatDuration);
                            chatDuration = newDur;
                            updateTimer();
                        }
                    }
                });
            }

            function startTimer(){
                setupFirebaseListener();
                setInterval(syncDurationFromServer, 5000);
                timerInterval = setInterval(function() {
                    if(chatEnded)
                        return false;

                    remainingTime--; // Decrement remaining time

                    if (remainingTime <= 0) {
                        remainingTime = 0; // Prevent negative time
                        clearInterval(timerInterval);
                        endChat(); // Call endChat if time is up
                    }

                    // Update the timer UI
                    updateTimer();

                      if(remainingTime == 90){
                       $('#insufficientTopUpModal').modal('show');
                    }
                    if(remainingTime == 30){
                       $('#insufficientTopUpModal').modal('show');
                    }

                    // fetchCurrentChatDuration();

                     let totalSeconds = chatDuration - remainingTime;
                    $("#endChat").prop("disabled", totalSeconds < 60);

                 }, 1000);

            }

            function setupFirebaseListener() {
                const chatId = '{{ $chatId }}'; // Your Laravel chat ID
                const db = firebase.firestore();

                // Listen to the specific document in 'updatechat' collection
                db.collection('updatechat').doc(chatId)
                    .onSnapshot((doc) => {
                        if (doc.exists) {
                            const firebaseData = doc.data();
                            const newDuration = firebaseData.duration;
                            const previousDuration = chatDuration;

                            // Update chatDuration
                            chatDuration = newDuration;

                            // Adjust remaining time only if duration increased
                            if (chatDuration > previousDuration) {
                                const additionalTime = chatDuration - previousDuration;
                                remainingTime += additionalTime;
                                console.log("Added additional time from Firebase:", additionalTime);

                                // Update UI immediately
                                updateTimer();
                            }
                        }
                    }, (error) => {
                        console.error("Firebase listener error:", error);
                    });
            }

        });

        $(document).ready(function() {
            $('#endChat').click(function(e) {
                e.preventDefault();
                endChat();
            });
        });



        $(window).on('beforeunload', function () {
            if (!chatEnded) {
                sendMessage(userId, astrologerId, "{{ authcheck()['name'] }} -> Chat Ended", true, null);
                endChat();
            }
        });


        $(document).ready(function () {
        $('#intakeBtn').click(function (e) {
            e.preventDefault();

            // Show loader and hide button
            $('#intakeBtn').hide();
            $('#loaderintakeBtn').show();

            setTimeout(function () {
                $('#intakeBtn').show();
                $('#loaderintakeBtn').hide();
            }, 3000);

            // Variables from PHP
            var astrocharge = parseFloat("{{ $getAstrologer['recordList'][0]['charge'] }}") || 0;
            var wallet_amount = parseFloat("{{ authcheck() ? $walletAmount : 0 }}") || 0;
            var chatId = "{{ $chatId }}";
            var token = "{{ session('token') }}";
            var astrologerId = "{{ $getAstrologer['recordList'][0]['id'] }}";
            var userId = {{ authcheck() ? authcheck()['id'] : 'null' }};

            var formData = $('#intakeForm').serialize();
            var urlParams = new URLSearchParams(formData);
            var chat_duration = parseInt(urlParams.get('chat_duration'), 10);
            if (!chat_duration || isNaN(chat_duration)) {
                toastr.error('Please select chat duration.');
                return;
            }

            // AJAX to get current chat duration
            $.ajax({
                url: "{{ route('api.getcurrentDuration', ['chatId' => $chatId]) }}",
                type: 'POST',
                success: function (response) {
                    if (response.chatDuration) {
                        // Calculate the remaining wallet amount
                        let chatDurationMinutes = response.chatDuration / 60;
                        let remainingWalletAmount = parseFloat((wallet_amount - (chatDurationMinutes * astrocharge)).toFixed(2));

                        var chat_duration_minutes = Math.ceil(chat_duration / 60);
                        var total_charge = parseFloat((astrocharge * chat_duration_minutes).toFixed(2));

                        if (total_charge <= remainingWalletAmount) {
                            // Continue chat
                            $.ajax({
                                url: "{{ route('api.updatechatMinute') }}",
                                type: 'POST',
                                data: {
                                    chat_duration: chat_duration,
                                    chatId: chatId,
                                },
                                success: function () {
                                    toastr.success('Chat time updated successfully');
                                    remainingTime += chat_duration;
                                    chatDuration += chat_duration;
                                    updateTimer();
                                    // Update Firebase for astrologer sync
                                    const db = firebase.firestore();
                                    console.log("Updating Firebase with duration:", chatDuration);
                                    db.collection('updatechat').doc(chatId).set({
                                        duration: chatDuration
                                    }, { merge: true });
                                    $('#intake').modal('hide');
                                    $('.modal-backdrop').remove(); // Ensure backdrop removal
                                    $('body').removeClass('modal-open'); // Re-enable scrolling

                                },
                                error: function (xhr) {
                                    toastr.error(xhr.responseText);
                                },
                            });
                        } else {
                            // Redirect to payment
                            $.ajax({
                                url: "{{ route('user.addpayment', ['token' => $token]) }}",
                                type: 'POST',
                                data: {
                                    amount: total_charge,
                                    payment_for:"topupchat",
                                    durationchat: chat_duration,
                                    chatId: chatId,
                                },
                                success: function (response) {
                                      $('#intake').modal('hide');
                                    $('.modal-backdrop').remove(); // Ensure backdrop removal
                                    $('body').removeClass('modal-open'); // Re-enable scrolling
                                     window.open(response.url, '_blank', 'width=800,height=600,resizable=yes,scrollbars=yes');
                                },
                                error: function (xhr) {
                                    toastr.error(xhr.responseText);
                                },
                            });
                        }
                    } else {
                        toastr.error('Invalid chat duration.');
                    }
                },
                error: function (xhr) {
                    let errorMessage = xhr.responseJSON ? xhr.responseJSON.message : xhr.responseText;
                    toastr.error(errorMessage || 'An error occurred while fetching the chat duration.');
                },
            });
        });
    });


    </script>
@endsection
