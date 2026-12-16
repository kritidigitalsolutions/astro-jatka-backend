@extends('frontend.layout.master')
<meta name="csrf-token" content="{{ csrf_token() }}">

@section('content')

<style>
    .sf_chat_button1 {
        display: none !important;
    }

    .master-chat-wrapper {
        padding: 24px 0 48px;
    }

    .master-chat-title {
        font-weight: 700;
        letter-spacing: -0.01em;
    }

    .master-chat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }

    .master-chat-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .master-chat-astrologer {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .master-chat-avatar {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #f59e0b;
        flex-shrink: 0;
    }

    .master-chat-name {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }

    .master-chat-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.75rem;
        font-weight: 600;
        color: #15803d;
        margin-top: 2px;
    }

    .master-chat-badge::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #22c55e;
        display: inline-block;
    }

    #timerContainer {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    #endChatForm {
        display: flex !important;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 0;
    }

    .chat-stat-pill {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #1e293b;
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 0.8125rem;
        font-weight: 600;
        white-space: nowrap;
    }

    #endChat,
    .leaveBtn {
        background: #dc2626 !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 999px !important;
        padding: 7px 18px !important;
        font-size: 0.8125rem !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        transition: background-color 0.2s ease, transform 0.15s ease;
    }

    #endChat:hover,
    .leaveBtn:hover {
        background: #b91c1c !important;
        color: #ffffff !important;
    }

    .master-chat-body {
        padding: 20px;
        background: #f1f5f9;
    }

    .chat-box {
        height: 440px;
        max-height: 60vh;
        overflow-y: auto;
        padding: 16px;
        border-radius: 12px;
        width: 100%;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .chat-message {
        margin-bottom: 0;
        display: flex;
        align-items: flex-end;
        width: 100%;
    }

    .chat-message.user {
        justify-content: flex-end;
    }

    .chat-message.assistant {
        justify-content: flex-start;
        background: transparent;
        box-shadow: none;
        border-radius: 0;
    }

    .chat-message p {
        display: inline-block;
        padding: 11px 16px;
        border-radius: 14px;
        margin: 0 !important;
        max-width: 78%;
        line-height: 1.55;
        font-size: 0.9375rem;
        word-break: break-word;
        white-space: pre-wrap;
    }

    .chat-message.user p {
        background-color: #1d4ed8;
        color: #ffffff;
        border-bottom-right-radius: 4px;
        box-shadow: 0 2px 8px rgba(29, 78, 216, 0.2);
    }

    .chat-message.assistant p {
        background-color: #f1f5f9;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-bottom-left-radius: 4px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
    }

    #loader-message p {
        display: inline-flex;
        align-items: center;
        gap: 12px;
    }

    .p {
        margin: 0 !important;
        padding: 0 !important;
        font-weight: 600;
        font-size: 0.875rem;
    }

    .typing-loader {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        margin: 0 20px 0 0;
        animation: line 1s linear infinite alternate;
    }

    @keyframes line {
        0% {
            background-color: currentColor;
            box-shadow: 11px 0 0 0 rgba(128, 128, 128, 0.35), 22px 0 0 0 rgba(128, 128, 128, 0.35);
        }
        50% {
            background-color: rgba(128, 128, 128, 0.35);
            box-shadow: 11px 0 0 0 currentColor, 22px 0 0 0 rgba(128, 128, 128, 0.35);
        }
        100% {
            background-color: rgba(128, 128, 128, 0.35);
            box-shadow: 11px 0 0 0 rgba(128, 128, 128, 0.35), 22px 0 0 0 currentColor;
        }
    }

    #random-questions-container {
        margin: 14px 0 0;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .question-box {
        display: inline-block;
        padding: 7px 14px;
        margin: 4px 6px 4px 0;
        background-color: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
        border-radius: 999px;
        font-size: 0.8125rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .question-box:hover {
        background-color: #1d4ed8;
        color: #ffffff;
        border-color: #1d4ed8;
    }

    .master-chat-footer {
        padding: 14px 20px;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
    }

    #chat-form {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
        margin: 0;
    }

    #chat-form #message {
        flex: 1 1 auto;
        width: auto;
        min-height: 46px;
        border-radius: 999px !important;
        padding: 10px 18px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #0f172a;
        font-size: 0.9375rem;
    }

    #chat-form #message:focus {
        outline: none;
        border-color: #f59e0b;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.25);
        background: #ffffff;
    }

    #send-btn {
        min-height: 46px;
        padding: 10px 24px;
        border-radius: 999px !important;
        background: #f59e0b;
        color: #0f172a;
        font-weight: 700;
        border: none;
        flex-shrink: 0;
        transition: background-color 0.2s ease, transform 0.15s ease;
    }

    #send-btn:hover:not(:disabled) {
        background: #d97706;
        color: #ffffff;
    }

    button:disabled, input:disabled, select:disabled, textarea:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    /* Dark Mode Theme Overrides (Astroway Obsidian & Gold) */
    body.home-dark-mode .master-chat-title {
        color: #f8fafc !important;
    }

    body.home-dark-mode .master-chat-card {
        background: #181512;
        border-color: rgba(251, 191, 36, 0.22);
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.55);
    }

    body.home-dark-mode .master-chat-header {
        background: #1f1a16;
        border-bottom-color: rgba(255, 255, 255, 0.1);
    }

    body.home-dark-mode .master-chat-name {
        color: #f8fafc;
    }

    body.home-dark-mode .master-chat-badge {
        color: #4ade80;
    }

    body.home-dark-mode .chat-stat-pill {
        background: #120f0d;
        border-color: rgba(255, 255, 255, 0.14);
        color: #f1f5f9;
    }

    body.home-dark-mode .master-chat-body {
        background: #120f0d;
    }

    body.home-dark-mode .chat-box {
        background: #0e0c0c;
        border-color: rgba(255, 255, 255, 0.1);
    }

    body.home-dark-mode .chat-message.user p {
        background-color: #ffd700;
        color: #0e0c0c;
        font-weight: 500;
        box-shadow: 0 4px 12px rgba(255, 215, 0, 0.2);
    }

    body.home-dark-mode .chat-message.assistant p {
        background-color: #241f1c;
        color: #f8fafc;
        border-color: rgba(255, 255, 255, 0.1);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }

    body.home-dark-mode .question-box {
        background-color: rgba(251, 191, 36, 0.12);
        color: #fde68a;
        border-color: rgba(251, 191, 36, 0.35);
    }

    body.home-dark-mode .question-box:hover {
        background-color: #ffd700;
        color: #0e0c0c;
        border-color: #ffd700;
    }

    body.home-dark-mode .master-chat-footer {
        background: #1f1a16;
        border-top-color: rgba(255, 255, 255, 0.1);
    }

    body.home-dark-mode #chat-form #message {
        background: #0e0c0c;
        color: #f8fafc;
        border-color: rgba(255, 255, 255, 0.18);
    }

    body.home-dark-mode #chat-form #message::placeholder {
        color: #94a3b8;
    }

    body.home-dark-mode #chat-form #message:focus {
        border-color: #ffd700;
        box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.28);
    }

    body.home-dark-mode #send-btn {
        background: #ffd700;
        color: #0e0c0c;
    }

    body.home-dark-mode #send-btn:hover:not(:disabled) {
        background: #ffea70;
        color: #0e0c0c;
    }

    @media (max-width: 767.98px) {
        .master-chat-wrapper {
            padding: 16px 0 32px;
        }

        .master-chat-header {
            padding: 12px 14px;
        }

        .master-chat-body {
            padding: 12px;
        }

        .chat-box {
            height: 380px;
            padding: 12px;
        }

        .chat-message p {
            max-width: 88%;
            font-size: 0.9rem;
        }

        .master-chat-footer {
            padding: 12px 14px;
        }

        #send-btn {
            padding: 10px 16px;
        }
    }
</style>

<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize; ">
                    <span class="text-white breadcrumbs">
                        <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i>
                        <span class="breadcrumbtext">Chat</span>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>
@php
$logo = DB::table('systemflag')
->where('name', 'AdminLogo')
->select('value')
->first();
@endphp

<div id="typing-loader" style="display: none;">
    <p class="p">Astrologer Thinking</p>
    <div class="typing-loader"></div>
</div>

<main class="content master-chat-wrapper">
    <div class="container">
        <h1 class="h4 mb-3 master-chat-title">AI Astrologer Chat</h1>
        <div class="master-chat-card">
            <div class="master-chat-header">
                <div class="master-chat-astrologer">
                    <img src="{{ asset(@$astrologer->image) }}"
                         onerror="this.onerror=null;this.src='{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}';"
                         class="master-chat-avatar"
                         alt="{{ @$astrologer->name ?? 'AI Astrologer' }}">
                    <div>
                        <div class="master-chat-name">{{ @$astrologer->name ?? 'AI Astrologer' }}</div>
                        <div class="master-chat-badge">Online • {{ @$currency['value'] }} {{ @$astrologer->chat_charge }}/min</div>
                    </div>
                </div>

                <div id="timerContainer">
                    <span id="countdownTimer" class="d-none"></span>
                    <form id="endChatForm" method="POST" action="{{ route('store.master.ai.chat.history') }}">
                        @csrf
                        <input type="hidden" id="csrf-token" value="{{ csrf_token() }}">

                        <div id="time" class="chat-stat-pill">Time: <span id="timerDisplayHHMMSS">00:00:00</span></div>
                        <div id="timerDisplayMinutes" hidden>Time (minutes): 0 minutes</div>
                        <div id="timerDisplayCharge" hidden>Total Charge: {{@$currency['value']}} 0.00</div>
                        <div class="chat-stat-pill">Balance: {{@$currency['value']}} <span id="availableBalance">{{@$user_balance}}</span></div>

                        <input type="hidden" name="user_balance" id="user_balance" value="{{@$user_balance}}">
                        <input type="hidden" name="chat_charge" id="chat_charge" value="{{@$astrologer->chat_charge}}">

                        <button type="button" class="btn view-more" id="endChat">End Chat</button>
                    </form>
                    <a href="{{url('/')}}" class="leaveBtn btn view-more" style="display: none;">Leave</a>
                </div>
            </div>

            <div class="master-chat-body">
                <div class="chat-box" id="chat-box"></div>
                <div id="random-questions-container" style="display: none;">
                    <div id="question1" class="question-box"></div>
                    <div id="question2" class="question-box"></div>
                </div>
            </div>

            <div class="master-chat-footer">
                <form id="chat-form">
                    <input type="text" id="message" name="message" class="form-control" placeholder="Type your astrology question here..." autocomplete="off" required>
                    <button type="submit" class="btn btn-chat" id="send-btn">Send</button>
                </form>
                <div class="text-danger mt-1"></div>
            </div>
        </div>
    </div>
</main>
@endsection
@section('scripts')


    <?php
    $userName = '';
    if (authcheck()) {
        $userName = authcheck()['name'];
    }
    ?>
    <?php
    $currency = $currency['value'];
    ?>
    <script type="text/javascript">
        $(document).ready(function () {
            if (localStorage.getItem('reloadAftSubmit')) {
                reloadAftSubmit();
            }
             $('.leaveBtn').hide();
            const currency = '<?php echo $currency; ?>';
            const userName = '<?php echo htmlspecialchars($userName, ENT_QUOTES, "UTF-8"); ?>';
            let timerInterval;

            let timer = parseInt(localStorage.getItem('timer')) || 0;
            let userBalance = parseFloat(localStorage.getItem('balance')) || parseFloat("{{$user_balance}}"); // Assuming you pass the initial user balance dynamically from your backend
            let chatCharge = parseFloat(document.getElementById("chat_charge").value);  // Get the chat charge value

            let totalCharge = 0;
            if(chatCharge !== null){
                if(userBalance > chatCharge){
                    $('#send-btn').prop('disabled', false);
                }else{
                    $('#send-btn').prop('disabled', true);
                }
                if(userBalance > chatCharge){
                    showLoader()

                    $.ajax({
                        url: '{{route("ask.master")}}',
                        type: 'POST',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            message: `Send me a greeting. My name is ${userName}, in less than 40 words in hindi.`,
                        },
                        success: function (response) {
                            if (response.message) {
                                hideLoader()
                                processMessageSequentially(response.message);

                                let timerInterval = setInterval(function() {
                                    let hours = Math.floor(timer / 3600);
                                    let minutes = Math.floor((timer % 3600) / 60);
                                    let seconds = timer % 60; // Remaining seconds

                                    // Format time as hh:mm:ss (with leading zeros for hours, minutes, and seconds if needed)
                                    let formattedTimeHHMMSS =
                                    (hours < 10 ? "0" : "") + hours + ":" +
                                    (minutes < 10 ? "0" : "") + minutes + ":" +
                                    (seconds < 10 ? "0" : "") + seconds;

                                    // Calculate the rounded minutes (rounding up if there are remaining seconds)
                                    let roundedMinutes = Math.ceil(timer / 60); // Round up to next minute if there are seconds

                                    // Format the rounded minutes
                                    let formattedTimeMinutes = roundedMinutes + " minute" + (roundedMinutes > 1 ? "s" : "");

                                    // Get chat charge from the input field
                                    let chatCharge = parseFloat(document.getElementById("chat_charge").value);

                                    // Multiply rounded minutes by chat charge
                                    let totalCharge = roundedMinutes * chatCharge;
                                    let availableBalance = {{$user_balance}} - totalCharge;
                                    let balance = {{$user_balance}}
                                    // Update the timer display for rounded minutes
                                    document.getElementById("timerDisplayMinutes").textContent = "Time (minutes): " + formattedTimeMinutes;
                                    document.getElementById("timerDisplayCharge").textContent = "Total Charge: " + currency + totalCharge.toFixed(2); // Format to 2 decimal places
                                    // Update the timer display for hh:mm:ss format
                                    document.getElementById("timerDisplayHHMMSS").textContent =  formattedTimeHHMMSS;
                                    document.getElementById("availableBalance").textContent =  availableBalance.toFixed(2); // Format to 2 decimal places

                                    updateLocalStorage();
                                    // Check if it's the end of the current minute (when seconds = 59)
                                    if (seconds === 59) {
                                        // Check if the total charge for the next minute exceeds the user balance
                                        let nextCharge = (roundedMinutes + 1) * chatCharge;  // Calculate the charge for the next minute

                                        if (nextCharge > userBalance) {
                                            // If the total charge exceeds the balance, stop the timer
                                            clearInterval(timerInterval); // Stop the timer
                                            document.getElementById("timerDisplayCharge").textContent = "Total Charge: " + currency + totalCharge.toFixed(2) + " (Insufficient balance to proceed)";
                                            submitChatData(timer)
                                        }
                                    }
                                    timer++;
                                }, 1000);  // Timer interval is set to 1 second

                                document.getElementById("endChat").addEventListener("click", function() {
                                    clearInterval(timerInterval);
                                    submitChatData(timer)
                                });

                            } else {
                                console.error('No message returned from ChatGPT');
                            }
                        },
                        error: function (xhr, status, error) {
                            console.error('Error occurred:', error);
                            hideLoader()
                            appendMessage('assistant', 'Please wait a second...');
                            location.reload();

                        }
                    });
                }else{
                    processMessageSequentially('⚠️ Please recharge your wallet to continue chatting!');

                    // Disable the "End" button instead of hiding it
                    // const endChatButton = document.getElementById("endChat");
                    // if (endChatButton) {
                    //     endChatButton.disabled = true;
                    // }
                    document.getElementById("endChat").style.display = "none";
                         $('.leaveBtn').show();

                    // Disable all form elements inside the chat-form
                    const chatFormElements = document.getElementById("chat-form").querySelectorAll('input, button, select, textarea');
                    chatFormElements.forEach(element => {
                        element.disabled = true; // Disable individual form elements inside the chat-form
                    });
                    toastr.warning('⚠️ Please recharge your wallet to continue chatting!');
                }
            }else{
                showLoader()

                $.ajax({
                    url: '{{route("ask.master")}}',
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        message: `Send me a greeting. My name is ${userName}, in less than 40 words in hindi.`,
                    },
                    success: function (response) {
                        if (response.message) {
                            hideLoader()
                            processMessageSequentially(response.message);

                            let timerInterval = setInterval(function() {
                                let hours = Math.floor(timer / 3600);
                                let minutes = Math.floor((timer % 3600) / 60);
                                let seconds = timer % 60; // Remaining seconds

                                // Format time as hh:mm:ss (with leading zeros for hours, minutes, and seconds if needed)
                                let formattedTimeHHMMSS =
                                (hours < 10 ? "0" : "") + hours + ":" +
                                (minutes < 10 ? "0" : "") + minutes + ":" +
                                (seconds < 10 ? "0" : "") + seconds;

                                // Calculate the rounded minutes (rounding up if there are remaining seconds)
                                let roundedMinutes = Math.ceil(timer / 60); // Round up to next minute if there are seconds

                                // Format the rounded minutes
                                let formattedTimeMinutes = roundedMinutes + " minute" + (roundedMinutes > 1 ? "s" : "");
                                // Get chat charge from the input field
                                let chatCharge = parseFloat(document.getElementById("chat_charge").value);

                                // Multiply rounded minutes by chat charge
                                let totalCharge = roundedMinutes * chatCharge;
                                let availableBalance = {{$user_balance}} - totalCharge;
                                let balance = {{$user_balance}}

                                // Update the timer display for rounded minutes
                                document.getElementById("timerDisplayMinutes").textContent = "Time (minutes): " + formattedTimeMinutes;
                                document.getElementById("timerDisplayCharge").textContent = "Total Charge: " + currency + totalCharge.toFixed(2); // Format to 2 decimal places
                                // Update the timer display for hh:mm:ss format
                                // document.getElementById("timerDisplayHHMMSS").textContent =  formattedTimeHHMMSS;
                                // document.getElementById("availableBalance").textContent =  availableBalance.toFixed(2); // Format to 2 decimal places

                                updateLocalStorage();
                                // Check if it's the end of the current minute (when seconds = 59)
                                // if (seconds === 59) {
                                //     // Check if the total charge for the next minute exceeds the user balance
                                //     let nextCharge = (roundedMinutes + 1) * chatCharge;  // Calculate the charge for the next minute

                                //     if (nextCharge > userBalance) {
                                //         // If the total charge exceeds the balance, stop the timer
                                //         clearInterval(timerInterval); // Stop the timer
                                //         document.getElementById("timerDisplayCharge").textContent = "Total Charge: INR " + totalCharge.toFixed(2) + " (Insufficient balance to proceed)";
                                //         submitChatData(timer)
                                //     }
                                // }
                                timer++;
                            }, 1000);  // Timer interval is set to 1 second
                            document.getElementById("endChat").addEventListener("click", function() {
                                clearInterval(timerInterval);
                                submitChatData(timer)
                            });

                        } else {
                            console.error('No message returned from ChatGPT');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('Error occurred:', error);
                        hideLoader()
                        appendMessage('assistant', 'Please wait a second...');
                        location.reload();
                        localStorage.removeItem('masterSubmitting');


                    }
                });
            }

            function updateLocalStorage() {
                localStorage.setItem('timer', timer);
                localStorage.setItem('balance', availableBalance);
            }
            function clearLocalStorage() {
                localStorage.removeItem('timer');
                localStorage.removeItem('balance');
            }

            window.addEventListener('unload', function () {
                console.log('unload')

                // This event will trigger when the page is actually unloaded, not when it's about to be unloaded.
                localStorage.removeItem('timer');
                localStorage.removeItem('balance');

                clearInterval(timerInterval); // Clear any ongoing timers
            });

            window.addEventListener('beforeunload', function (e) {

                if (!localStorage.getItem('masterSubmitting')) {
                    console.log('false');
                    clearInterval(timerInterval);
                    localStorage.removeItem('timer');
                    localStorage.removeItem('balance');
                    submitChatData(timer);
                }else{
                    localStorage.setItem('reloadAftSubmit', 'true');
                    console.log('true');
                } // Submit chat data (your function)

            });
            function reloadAftSubmit(){
                localStorage.removeItem('masterSubmitting');
                localStorage.removeItem('timer');
                localStorage.removeItem('balance');
                window.location.href = "{{route('front.home')}}";
            }
            // Function to send chat data and handle the response
            function submitChatData(timer) {
                // Prepare the data
                const data = {
                    astrologer_id: {{$astrologer->id}}, // You can dynamically pass this if needed
                    timeDuraction: timer,
                    _token: $('meta[name="csrf-token"]').attr('content'), // CSRF Token
                    message: 'Chat ended successfully.'
                };

                // Log the form submission process
                localStorage.setItem('masterSubmitting', 'true');
                localStorage.setItem('refreshRedirectMaster', 'true');
                clearLocalStorage();
                // Start the fetch process
                const routeUrl = '{{ route("store.master.ai.chat.history") }}'; // Route for your API

                fetch(routeUrl, { // Replace with your actual API endpoint URL
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(data) // Send data as JSON
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.text();
                })
                .then(data => {
                    try {
                        const jsonData = JSON.parse(data); // Parse the response as JSON
                        toastr.success(jsonData.message); // Show success message using toastr

                        // Disable the "End Chat" button
                        document.getElementById("endChat").style.display = "none";
                         $('.leaveBtn').show();
                        // const endChatButton = document.getElementById("endChat");
                        // if (endChatButton) {
                        //     endChatButton.disabled = true;
                        // }

                        // Disable all form elements inside the chat-form
                        const chatFormElements = document.getElementById("chat-form").querySelectorAll('input, button, select, textarea');
                        chatFormElements.forEach(element => {
                            element.disabled = true;
                        });

                        // Create and display an alert message
                        const messageElement = document.createElement('div');
                        messageElement.className = "alert alert-danger";
                        messageElement.textContent = "Chat ended!";
                        messageElement.style.width = "100%";
                        messageElement.style.textAlign = "center";
                        messageElement.style.marginBottom = "15px";

                        // Insert the message element before the chat-form
                        document.getElementById("chat-form").parentNode.insertBefore(messageElement, document.getElementById("chat-form"));
                    } catch (e) {
                        console.error('Error parsing JSON:', e);
                        console.log('Response data:', data); // Log the raw response
                        toastr.error('An error occurred while processing the response.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    toastr.error('An error occurred while submitting the form. Please try again.');
                });
            }

            isLeaving = false;
            function showConfirmation(event) {
                if (!localStorage.getItem('masterSubmitting') && !isLeaving) {
                    event.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        text: 'You have an active chat. Do you want to end the chat and leave?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, leave',
                        cancelButtonText: 'No, stay'
                    }).then((result) => {

                        if (result.isConfirmed) {
                            clearInterval(timerInterval);
                            submitChatData(timer)
                            clearLocalStorage();
                            isLeaving = true; // Set flag to allow the navigation to proceed
                            const targetUrl = event.target.href;
                            checkRouteAndNavigate(targetUrl);
                        }else {
                            isLeaving = false; // Reset flag
                        }
                    });
                }
            }

            // Intercept clicks on anchor (<a>) elements
                document.querySelectorAll('a').forEach(function(anchor) {
                    anchor.addEventListener('click', showConfirmation);
                });


                // Function to get two random questions
                var questions = @json($questions);

                function getRandomQuestions() {
                    const randomIndex1 = Math.floor(Math.random() * questions.length);
                    let randomIndex2 = Math.floor(Math.random() * questions.length);

                    // Ensure the second index is different from the first
                    while (randomIndex1 === randomIndex2) {
                        randomIndex2 = Math.floor(Math.random() * questions.length);
                    }

                    console.log("Random Questions:", questions[randomIndex1], questions[randomIndex2]); // Debugging line
                    return [questions[randomIndex1], questions[randomIndex2]];
                }

                // Function to display the random questions in the view
                function displayRandomQuestions() {
                    const randomQuestions = getRandomQuestions();

                    // Get the div elements where the questions will be displayed
                    const question1Div = document.getElementById('question1');
                    const question2Div = document.getElementById('question2');
                    const questionsContainer = document.getElementById('random-questions-container');

                    // If there are valid questions
                    if (randomQuestions[0] && randomQuestions[1]) {
                        // Show the questions container
                        questionsContainer.style.display = 'block';

                        // Set the text content for each question
                        question1Div.textContent = randomQuestions[0];
                        question2Div.textContent = randomQuestions[1];

                        // Add click event listeners to each question
                        question1Div.addEventListener('click', function () {
                            $('#message').val(randomQuestions[0]);  // Set message input field with the clicked question
                            $('#chat-form').submit();  // Submit the form
                        });

                        question2Div.addEventListener('click', function () {
                            $('#message').val(randomQuestions[1]);  // Set message input field with the clicked question
                            $('#chat-form').submit();  // Submit the form
                        });
                    } else {
                        // If no questions, hide the questions container
                        questionsContainer.style.display = 'none';
                    }
                }



                //---------------------------chat-botton-------------------------------------

                $('#chat-form').on('submit', function (e) {
                    e.preventDefault();
                    const message = $('#message').val().trim();

                    if (message) {
                        appendMessage('user', escapeHtml(message));
                        showLoader()
                        $.ajax({
                            url: '{{route("ask.master")}}',
                            type: 'POST',
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content'),
                                message: message,
                            },
                            success: function (response) {
                                hideLoader()
                                // displayRandomQuestions();

                                if (response.message) {
                                    processMessageSequentially(response.message);
                                } else {
                                    console.error('Response message is undefined');
                                    appendMessage('assistant', 'An error occurred: No message returned.');
                                }
                            },
                            error: function (xhr, status, error) {
                                console.error('Error occurred:', error);
                                hideLoader()
                                appendMessage('assistant', 'Please wait a second...');
                                location.reload();
                                localStorage.removeItem('masterSubmitting');

                            }
                        });
                        $('#message').val('');
                    }
                });

                async function processMessageSequentially(text) {
                    const paragraphs = text.split("\n\n");  // Split text into paragraphs based on double new lines (or you can adjust the delimiter)
                    for (let paragraph of paragraphs) {
                        await appendMessageWithTypewriterEffect('assistant', paragraph);
                    }
                }

                async function appendMessageWithTypewriterEffect(role, text) {
                    const chatBox = $('#chat-box');  // Assuming #chat-box exists in your HTML
                    const messageHtml = $(`<div class="chat-message ${role}"><p></p></div>`);
                    chatBox.append(messageHtml);

                    let index = 0;
                    const messageParagraph = messageHtml.find('p');  // Find the <p> element inside the div
                        $('#send-btn').prop('disabled', true);
                        while (index < text.length) {
                            messageParagraph.text(messageParagraph.text() + text[index]);  // Update the text of the <p> tag
                                index++;
                                scrollToBottom();
                                await new Promise(resolve => setTimeout(resolve, 25)); // Adjust speed here (50ms per character)
                            }
                            $('#send-btn').prop('disabled', false);
                        }

                        function appendMessage(role, text) {
                            const messageHtml = `
                            <div class="chat-message ${role}">
                                <p>${text}</p>
                            </div>
                            `;
                            $('#chat-box').append(messageHtml);
                            // $('#chat-box').scrollTop($('#chat-box')[0].scrollHeight);
                            scrollToBottom();
                        }

                        function escapeHtml(text) {
                            return text.replace(/</g, "&lt;").replace(/>/g, "&gt;");
                        }

                    });
                    // Function to show the loader
                    function showLoader() {
                        let typing = document.getElementById('typing-loader').innerHTML;

                        $('#send-btn').prop('disabled', true);
                        if ($('#loader-message').length === 0) {
                            const messageHtml1 = `
                                <div class="chat-message assistant" id="loader-message">
                                    <p>${typing}</p>
                                </div>
                            `;
                            $('#chat-box').append(messageHtml1);
                            scrollToBottom();
                            // $('#chat-box').scrollTop($('#chat-box')[0].scrollHeight); // Scroll to bottom
                        }
                    }

                    // Function to hide the loader
                    function hideLoader() {
                        $('#send-btn').prop('disabled', false);
                        $('#loader-message').remove(); // Remove the loader element from the DOM
                    }

                    function scrollToBottom() {
                    const chatBox = $('#chat-box');
                        chatBox.scrollTop(chatBox[0].scrollHeight);
                    }


                </script>



                @endsection
