const express = require('express');
const nodemailer = require('nodemailer');
const cors = require('cors');
const crypto = require('crypto');

const app = express();

// Middleware
app.use(express.json());
app.use(cors({
    origin: '*', // Allow all origins for testing
    methods: ['GET', 'POST'],
    allowedHeaders: ['Content-Type']
}));

// Store OTPs temporarily
const otpStore = new Map();

// Email configuration - REPLACE WITH YOUR ACTUAL CREDENTIALS
const transporter = nodemailer.createTransport({
    service: 'gmail',
    auth: {
        user: 'harikathunu.53@gmail.com',  // Replace with your actual Gmail
        pass: 'uohs sepc wvsr mfml'       // Replace with your 16-digit app password
    }
});

// Test route
app.get('/', (req, res) => {
    res.json({ 
        message: 'OTP Server is running!',
        endpoints: {
            sendOTP: 'POST /api/send-otp',
            verifyOTP: 'POST /api/verify-otp',
            resendOTP: 'POST /api/resend-otp'
        }
    });
});

// Generate OTP
function generateOTP() {
    return crypto.randomInt(100000, 999999).toString();
}

// Send OTP endpoint
app.post('/api/send-otp', async (req, res) => {
    try {
        const { email } = req.body;
        
        console.log('Received request for email:', email); // Debug log

        if (!email) {
            return res.status(400).json({ error: 'Email is required' });
        }

        // Generate OTP
        const otp = generateOTP();
        const expiresAt = Date.now() + 10 * 60 * 1000; // 10 minutes

        // Store OTP
        otpStore.set(email, { otp, expiresAt });

        console.log(`OTP generated for ${email}: ${otp}`); // Debug log

        // Email content
        const mailOptions = {
            from: 'YOUR_EMAIL@gmail.com',  // Replace with your email
            to: email,
            subject: 'Your OTP for Login Verification',
            html: `
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;">
                    <h2 style="color: #333; text-align: center;">OTP Verification</h2>
                    <p style="font-size: 16px; color: #555;">Your One-Time Password (OTP) is:</p>
                    <div style="background: #f4f4f4; padding: 20px; text-align: center; border-radius: 5px; margin: 20px 0;">
                        <h1 style="font-size: 48px; letter-spacing: 10px; color: #007bff; margin: 0;">${otp}</h1>
                    </div>
                    <p style="font-size: 14px; color: #777;">This OTP is valid for 10 minutes.</p>
                    <p style="font-size: 14px; color: #777;">If you didn't request this, please ignore this email.</p>
                </div>
            `
        };

        // Send email
        await transporter.sendMail(mailOptions);
        
        console.log('OTP sent successfully to:', email); // Debug log
        
        res.status(200).json({ 
            success: true,
            message: 'OTP sent successfully',
            expiresIn: '10 minutes'
        });

    } catch (error) {
        console.error('Error sending OTP:', error);
        res.status(500).json({ 
            success: false,
            error: 'Failed to send OTP. Please check your email configuration.' 
        });
    }
});

// Verify OTP endpoint
app.post('/api/verify-otp', (req, res) => {
    try {
        const { email, otp } = req.body;

        console.log('Verifying OTP for:', email, 'OTP:', otp); // Debug log

        if (!email || !otp) {
            return res.status(400).json({ 
                success: false,
                error: 'Email and OTP are required' 
            });
        }

        // Get stored OTP
        const storedData = otpStore.get(email);

        if (!storedData) {
            return res.status(400).json({ 
                success: false,
                error: 'No OTP found for this email. Please request a new OTP.' 
            });
        }

        // Check if OTP expired
        if (Date.now() > storedData.expiresAt) {
            otpStore.delete(email);
            return res.status(400).json({ 
                success: false,
                error: 'OTP has expired. Please request a new OTP.' 
            });
        }

        // Verify OTP
        if (storedData.otp !== otp) {
            return res.status(400).json({ 
                success: false,
                error: 'Invalid OTP. Please try again.' 
            });
        }

        // OTP verified successfully
        otpStore.delete(email); // Remove used OTP
        
        console.log('OTP verified successfully for:', email); // Debug log
        
        res.status(200).json({ 
            success: true,
            message: 'OTP verified successfully',
            verified: true
        });

    } catch (error) {
        console.error('Error verifying OTP:', error);
        res.status(500).json({ 
            success: false,
            error: 'Failed to verify OTP' 
        });
    }
});

// Resend OTP endpoint
app.post('/api/resend-otp', async (req, res) => {
    try {
        const { email } = req.body;
        
        console.log('Resending OTP for:', email); // Debug log

        if (!email) {
            return res.status(400).json({ 
                success: false,
                error: 'Email is required' 
            });
        }

        // Delete old OTP
        otpStore.delete(email);

        // Generate new OTP
        const otp = generateOTP();
        const expiresAt = Date.now() + 10 * 60 * 1000;

        otpStore.set(email, { otp, expiresAt });

        console.log(`New OTP for ${email}: ${otp}`); // Debug log

        // Send email
        const mailOptions = {
            from: 'YOUR_EMAIL@gmail.com',
            to: email,
            subject: 'New OTP for Login Verification',
            html: `
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;">
                    <h2 style="color: #333; text-align: center;">New OTP Generated</h2>
                    <p style="font-size: 16px; color: #555;">Your new One-Time Password (OTP) is:</p>
                    <div style="background: #f4f4f4; padding: 20px; text-align: center; border-radius: 5px; margin: 20px 0;">
                        <h1 style="font-size: 48px; letter-spacing: 10px; color: #28a745; margin: 0;">${otp}</h1>
                    </div>
                    <p style="font-size: 14px; color: #777;">This OTP is valid for 10 minutes.</p>
                    <p style="font-size: 14px; color: #777;">If you didn't request this, please ignore this email.</p>
                </div>
            `
        };

        await transporter.sendMail(mailOptions);
        
        console.log('New OTP sent successfully to:', email); // Debug log
        
        res.status(200).json({ 
            success: true,
            message: 'New OTP sent successfully' 
        });

    } catch (error) {
        console.error('Error resending OTP:', error);
        res.status(500).json({ 
            success: false,
            error: 'Failed to resend OTP' 
        });
    }
});

const PORT = 5000;
app.listen(PORT, () => {
    console.log(`✅ Server is running on http://localhost:${PORT}`);
    console.log(`📧 Email service configured for: YOUR_EMAIL@gmail.com`);
    console.log(`📝 Available endpoints:`);
    console.log(`   - GET  /`);
    console.log(`   - POST /api/send-otp`);
    console.log(`   - POST /api/verify-otp`);
    console.log(`   - POST /api/resend-otp`);
});