// // Import Firebase SDK
// import { initializeApp } from "firebase/app";
// import { getAuth, RecaptchaVerifier, signInWithPhoneNumber } from "firebase/auth";
// import { getDatabase } from "firebase/database"; // Import Firebase Database functions



// // Firebase configuration (replace with your credentials)
// const firebaseConfig = {
//     apiKey: "AIzaSyD5fog12daZ3A5jEj5bnCkzw5xesubQVZU",
//     authDomain: "neemuch-mandir.firebaseapp.com",
//     databaseURL: "https://neemuch-mandir-default-rtdb.firebaseio.com",
//     projectId: "neemuch-mandir",
//     storageBucket: "neemuch-mandir.firebasestorage.app",
//     messagingSenderId: "323901240705",
//     appId: "1:323901240705:web:8221be64867021f1e5a480",
//     measurementId: "G-HZVSFH2SL7"
// };

// // Initialize Firebase
// const app = initializeApp(firebaseConfig);

// const auth = getAuth(app); 
// const database = getDatabase(app); // Initialize Firebase Database


// try {
//     auth.useDeviceLanguage();
//     auth.settings.appVerificationDisabledForTesting = false; // Disable test mode
//     console.log("Firebase initialized successfully.");
// } catch (error) {

//     console.error("Firebase initialization error:", error);
// }

// export { auth, RecaptchaVerifier, signInWithPhoneNumber, database }; // Export the database
