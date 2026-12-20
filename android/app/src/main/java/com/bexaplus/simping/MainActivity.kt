package com.bexaplus.simping

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import com.bexaplus.simping.system.Graph
import com.bexaplus.simping.system.Notifications
import com.bexaplus.simping.ui.SimPingApp

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        Notifications.ensureChannels(this)
        val graph = Graph.get(this)
        setContent { MaterialTheme { Surface { SimPingApp(graph) } } }
    }
}
