package com.annapoorna.signage.player.kiosk

import android.app.admin.DeviceAdminReceiver
import android.app.admin.DevicePolicyManager
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.util.Log
import com.annapoorna.signage.player.MainActivity

/** Enables single-app kiosk behavior after this app is provisioned as device owner. */
class SignageDeviceAdminReceiver : DeviceAdminReceiver() {
    override fun onEnabled(context: Context, intent: Intent) {
        super.onEnabled(context, intent)

        val policyManager = context.getSystemService(DevicePolicyManager::class.java)
        if (!policyManager.isDeviceOwnerApp(context.packageName)) {
            Log.w(TAG, "Device admin enabled, but app is not device owner; kiosk setup skipped")
            return
        }

        val admin = ComponentName(context, SignageDeviceAdminReceiver::class.java)
        try {
            policyManager.setLockTaskPackages(admin, arrayOf(context.packageName))
            Log.i(TAG, "Signage app allowlisted for Lock Task mode")
        } catch (error: RuntimeException) {
            Log.e(TAG, "Unable to configure Lock Task mode", error)
        }

        try {
            val homeFilter = IntentFilter(Intent.ACTION_MAIN).apply {
                addCategory(Intent.CATEGORY_HOME)
                addCategory(Intent.CATEGORY_DEFAULT)
            }
            policyManager.addPersistentPreferredActivity(
                admin,
                homeFilter,
                ComponentName(context, MainActivity::class.java)
            )
            Log.i(TAG, "Signage app registered as the persistent home screen")
        } catch (error: RuntimeException) {
            Log.e(TAG, "Unable to configure signage app as the home screen", error)
        }
    }

    private companion object {
        const val TAG = "SignageDeviceAdmin"
    }
}
