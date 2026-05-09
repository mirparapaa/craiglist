require('dotenv').config();
const express = require('express');
const cors = require('cors');
const mysql = require('mysql2/promise');

const app = express();
const PORT = process.env.PORT || 3000;

// Middleware
app.use(cors());
app.use(express.json());
app.use(express.static('../frontend'));

// Database connection
const dbConfig = {
    host: process.env.DB_HOST || 'localhost',
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASSWORD || '',
    database: process.env.DB_NAME || 'craigslist_db',
    port: process.env.DB_PORT || 3306
};

// Create connection pool
const pool = mysql.createPool(dbConfig);

// Test database connection
async function testConnection() {
    try {
        const connection = await pool.getConnection();
        console.log('Database connected successfully');
        connection.release();
    } catch (error) {
        console.error('Database connection failed:', error);
    }
}

// Routes
app.get('/api', (req, res) => {
    res.json({ 
        message: 'Welcome to Craigslist Malaysia API',
        version: '1.0.0'
    });
});

// Auth routes
app.post('/api/register', async (req, res) => {
    try {
        const { email, password, name } = req.body;
        
        // Check if user exists
        const [existing] = await pool.execute(
            'SELECT * FROM users WHERE email = ?',
            [email]
        );
        
        if (existing.length > 0) {
            return res.status(400).json({ error: 'User already exists' });
        }
        
        // Create user (in production, hash password)
        const [result] = await pool.execute(
            'INSERT INTO users (email, password, name, created_at) VALUES (?, ?, ?, NOW())',
            [email, password, name]
        );
        
        res.status(201).json({
            message: 'User created successfully',
            userId: result.insertId
        });
    } catch (error) {
        console.error('Registration error:', error);
        res.status(500).json({ error: 'Internal server error' });
    }
});

app.post('/api/login', async (req, res) => {
    try {
        const { email, password } = req.body;
        
        const [users] = await pool.execute(
            'SELECT * FROM users WHERE email = ? AND password = ?',
            [email, password]
        );
        
        if (users.length === 0) {
            return res.status(401).json({ error: 'Invalid credentials' });
        }
        
        const user = users[0];
        delete user.password;
        
        res.json({
            message: 'Login successful',
            user,
            token: 'demo-token-123' // In production, use JWT
        });
    } catch (error) {
        console.error('Login error:', error);
        res.status(500).json({ error: 'Internal server error' });
    }
});

// Posts routes
app.get('/api/posts', async (req, res) => {
    try {
        const { category, limit = 20, offset = 0 } = req.query;
        
        let query = 'SELECT * FROM posts WHERE status = "active"';
        const params = [];
        
        if (category) {
            query += ' AND category = ?';
            params.push(category);
        }
        
        query += ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
        params.push(parseInt(limit), parseInt(offset));
        
        const [posts] = await pool.execute(query, params);
        res.json(posts);
    } catch (error) {
        console.error('Error fetching posts:', error);
        res.status(500).json({ error: 'Internal server error' });
    }
});

app.post('/api/posts', async (req, res) => {
    try {
        const { 
            title, 
            description, 
            price, 
            category, 
            location,
            images,
            userId 
        } = req.body;
        
        const [result] = await pool.execute(
            `INSERT INTO posts 
            (title, description, price, category, location, images, user_id, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())`,
            [title, description, price, category, location, JSON.stringify(images), userId]
        );
        
        res.status(201).json({
            message: 'Post created successfully',
            postId: result.insertId
        });
    } catch (error) {
        console.error('Error creating post:', error);
        res.status(500).json({ error: 'Internal server error' });
    }
});

app.get('/api/posts/:id', async (req, res) => {
    try {
        const { id } = req.params;
        
        const [posts] = await pool.execute(
            `SELECT p.*, u.name as seller_name, u.email as seller_email 
             FROM posts p 
             JOIN users u ON p.user_id = u.id 
             WHERE p.id = ?`,
            [id]
        );
        
        if (posts.length === 0) {
            return res.status(404).json({ error: 'Post not found' });
        }
        
        res.json(posts[0]);
    } catch (error) {
        console.error('Error fetching post:', error);
        res.status(500).json({ error: 'Internal server error' });
    }
});

// Categories
app.get('/api/categories', async (req, res) => {
    try {
        const [categories] = await pool.execute(
            'SELECT category, COUNT(*) as count FROM posts GROUP BY category'
        );
        res.json(categories);
    } catch (error) {
        console.error('Error fetching categories:', error);
        res.status(500).json({ error: 'Internal server error' });
    }
});

// Jobs
app.get('/api/jobs', async (req, res) => {
    try {
        const [jobs] = await pool.execute(
            `SELECT * FROM posts 
             WHERE category = 'jobs' 
             AND status = 'active' 
             ORDER BY created_at DESC 
             LIMIT 10`
        );
        res.json(jobs);
    } catch (error) {
        console.error('Error fetching jobs:', error);
        res.status(500).json({ error: 'Internal server error' });
    }
});

// Community posts
app.get('/api/community', async (req, res) => {
    try {
        const [posts] = await pool.execute(
            `SELECT * FROM community_posts 
             ORDER BY created_at DESC 
             LIMIT 10`
        );
        res.json(posts);
    } catch (error) {
        console.error('Error fetching community posts:', error);
        res.status(500).json({ error: 'Internal server error' });
    }
});

// Serve frontend
app.get('*', (req, res) => {
    res.sendFile('index.html', { root: '../frontend' });
});

// Start server
app.listen(PORT, () => {
    console.log(`Server running on http://localhost:${PORT}`);
    testConnection();
});