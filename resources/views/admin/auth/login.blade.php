<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>Admin Login | {{ config('app.name') }}</title>
    <meta name="description" content="Admin Login | {{ config('app.name') }}" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <link rel="canonical" href="https://keenthemes.com/metronic" />

    <!-- Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" />

    <!-- Styles -->
    <style>
        :root {
            --primary-color: #3699FF;
            --primary-light: #E1F0FF;
            --secondary-color: #E5EAEE;
            --success-color: #1BC5BD;
            --danger-color: #F64E60;
            --warning-color: #FFA800;
            --dark-color: #181C32;
            --light-color: #F3F6F9;
            --gray-100: #F3F6F9;
            --gray-200: #EBEDF3;
            --gray-300: #E4E6EF;
            --gray-400: #D1D3E0;
            --gray-500: #B5B5C3;
            --gray-600: #7E8299;
            --gray-700: #5E6278;
            --gray-800: #3F4254;
            --gray-900: #181C32;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            color: var(--gray-800);
            line-height: 1.6;
        }

        .login-container {
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }

        .login-header {
            padding: 30px 30px 20px;
            text-align: center;
            border-bottom: 1px solid var(--gray-200);
        }

        .logo {
            height: 80px;
            background-image: url('{{ url('/') }}/assets/media/logos/logo.png');
            background-position: center;
            background-repeat: no-repeat;
            background-size: contain;
            margin-bottom: 15px;
        }

        .login-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 8px;
        }

        .login-subtitle {
            color: var(--gray-600);
            font-size: 14px;
        }

        .login-body {
            padding: 30px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-danger {
            background-color: rgba(246, 78, 96, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(246, 78, 96, 0.2);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid var(--gray-300);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(54, 153, 255, 0.1);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
        }

        .checkbox {
            position: relative;
            margin-left: 8px;
        }

        .checkbox input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }

        .checkmark {
            height: 18px;
            width: 18px;
            background-color: white;
            border: 1px solid var(--gray-400);
            border-radius: 4px;
            display: inline-block;
            position: relative;
        }

        .checkbox input:checked~.checkmark {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .checkmark:after {
            content: "";
            position: absolute;
            display: none;
            left: 6px;
            top: 2px;
            width: 4px;
            height: 8px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }

        .checkbox input:checked~.checkmark:after {
            display: block;
        }

        .forgot-link {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .forgot-link:hover {
            text-decoration: underline;
        }

        .btn {
            display: inline-block;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            width: 100%;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #2d8ae6;
        }

        .login-form {
            display: block;
        }

        .forgot-form {
            display: none;
        }

        .forgot-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .forgot-subtitle {
            color: var(--gray-600);
            font-size: 14px;
            margin-bottom: 25px;
        }

        .forgot-actions {
            display: flex;
            gap: 10px;
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--gray-300);
            color: var(--gray-700);
        }

        .btn-outline:hover {
            background-color: var(--gray-100);
        }

        @media (max-width: 576px) {
            .login-container {
                padding: 10px;
            }

            .login-body {
                padding: 20px;
            }

            .form-options {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .forgot-actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo"></div>
                <h1 class="login-title">{{ __('admin.Sign In To Admin') }}</h1>
                <p class="login-subtitle">{{ __('admin.Enter your details to login to your account:') }}</p>
            </div>

            <div class="login-body">
                <!-- Error Messages -->
                @if (session()->has('error'))
                    <div class="alert alert-danger">
                        {{ session()->get('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert">
                        @foreach ($errors->all() as $error)
                            <div class="alert alert-danger mb-2">
                                {{ $error }}
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Login Form -->
                <div class="login-form" id="loginForm">
                    <form method="POST" id="kt_login_signin_form">
                        @csrf
                        <div class="form-group">
                            <input class="form-control" type="text" placeholder="{{ __('admin.Email') }}"
                                name="email" value="{{ old('email') }}" autocomplete="off" />
                        </div>
                        <div class="form-group">
                            <input class="form-control" type="password" placeholder="{{ __('admin.Password') }}"
                                name="password" />
                        </div>
                        <div class="form-options">
                            <div class="checkbox-wrapper">
                                {{-- <label class="checkbox">
                                    <input type="checkbox" name="remember" value="1"
                                        {{ old('remember') ? 'checked' : '' }} />
                                    <span class="checkmark"></span>
                                    {{ __('admin.Remember me') }}
                                </label> --}}
                            </div>
                            {{-- <a href="javascript:;" class="forgot-link" id="forgotPasswordLink">
                                {{ __('admin.Forget Password ?') }}
                            </a> --}}
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                {{ __('admin.Sign In') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Forgot Password Form -->
                <div class="forgot-form" id="forgotForm">
                    <h3 class="forgot-title">{{ __('admin.Forgotten Password ?') }}</h3>
                    <p class="forgot-subtitle">{{ __('admin.Enter your email to reset your password') }}</p>
                    <form class="form" id="kt_login_forgot_form">
                        <div class="form-group">
                            <input class="form-control" type="text" placeholder="{{ __('admin.Email') }}"
                                name="email" autocomplete="off" />
                        </div>
                        <div class="form-group forgot-actions">
                            <button type="button" id="cancelForgotPassword" class="btn btn-outline">
                                {{ __('admin.Cancel') }}
                            </button>
                            <button type="submit" class="btn btn-primary">
                                {{ __('admin.Request') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle between login and forgot password forms
        document.getElementById('forgotPasswordLink').addEventListener('click', function() {
            document.getElementById('loginForm').style.display = 'none';
            document.getElementById('forgotForm').style.display = 'block';
        });

        document.getElementById('cancelForgotPassword').addEventListener('click', function() {
            document.getElementById('forgotForm').style.display = 'none';
            document.getElementById('loginForm').style.display = 'block';
        });

        // Form validation could be added here
        document.getElementById('kt_login_signin_form').addEventListener('submit', function(e) {
            // Add validation logic here if needed
        });

        document.getElementById('kt_login_forgot_form').addEventListener('submit', function(e) {
            e.preventDefault();
            // Add forgot password logic here
            alert('Password reset request functionality would be implemented here');
        });
    </script>
</body>

</html>
