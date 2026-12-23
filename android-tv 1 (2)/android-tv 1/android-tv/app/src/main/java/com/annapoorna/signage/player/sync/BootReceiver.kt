package com.annapoorna.signage.player.sync

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.os.Build
import android.os.PowerManager
import android.util.Log
import androidx.core.app.NotificationCompat
import com.annapoorna.signage.player.MainActivity

class BootReceiver : BroadcastReceiver() {
    private val tag = "BootReceiver"

    override fun onReceive(context: Context, intent: Intent) {
        val action = intent.action
        Log.i(tag, "Received boot/power event: $action")

        val wakeLock = try {
            val pm = context.getSystemService(Context.POWER_SERVICE) as? PowerManager
            pm?.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "annapoorna:boot_wakelock")?.apply {
                acquire(10000L) // Keep CPU active for up to 10 seconds to ensure launch completes
            }
        } catch (e: Exception) {
            Log.w(tag, "Could not acquire WakeLock during boot launch", e)
            null
        }

        try {
            val launchIntent = Intent(context, MainActivity::class.java).apply {
                addFlags(
                    Intent.FLAG_ACTIVITY_NEW_TASK or
                    Intent.FLAG_ACTIVITY_CLEAR_TOP or
                    Intent.FLAG_ACTIVITY_SINGLE_TOP or
                    Intent.FLAG_ACTIVITY_REORDER_TO_FRONT
                )
            }

            // Direct activity launch
            try {
                context.startActivity(launchIntent)
                Log.i(tag, "Successfully invoked startActivity for Annapoorna TV Player")
            } catch (e: Exception) {
                Log.w(tag, "Direct startActivity restricted; attempting full-screen notification fallback", e)
            }

            // Fallback for Android 10+ (API 29+) background activity start restrictions
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                launchViaFullScreenIntent(context, launchIntent)
            }
        } finally {
            try {
                if (wakeLock?.isHeld == true) {
                    wakeLock.release()
                }
            } catch (_: Exception) {}
        }
    }

    private fun launchViaFullScreenIntent(context: Context, launchIntent: Intent) {
        try {
            val notificationManager = context.getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager
                ?: return

            val channelId = "annapoorna_boot_channel"
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                val channel = NotificationChannel(
                    channelId,
                    "Annapoorna Signage Auto-Start",
                    NotificationManager.IMPORTANCE_HIGH
                ).apply {
                    description = "Used to launch Annapoorna Signage when TV turns on"
                    setSound(null, null)
                    enableVibration(false)
                }
                notificationManager.createNotificationChannel(channel)
            }

            val flags = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
            } else {
                PendingIntent.FLAG_UPDATE_CURRENT
            }

            val pendingIntent = PendingIntent.getActivity(context, 0, launchIntent, flags)

            val notification = NotificationCompat.Builder(context, channelId)
                .setSmallIcon(android.R.drawable.ic_media_play)
                .setContentTitle("Annapoorna Signage")
                .setContentText("Launching Digital Signage Player...")
                .setPriority(NotificationCompat.PRIORITY_MAX)
                .setCategory(NotificationCompat.CATEGORY_ALARM)
                .setFullScreenIntent(pendingIntent, true)
                .setAutoCancel(true)
                .build()

            notificationManager.notify(1001, notification)
            Log.i(tag, "Dispatched full-screen intent notification to foreground Annapoorna TV Player")
        } catch (e: Exception) {
            Log.e(tag, "Failed to launch via full screen notification", e)
        }
    }
}
