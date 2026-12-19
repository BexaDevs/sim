# libsodium is reached through JNA: keep its native interface and JNA itself.
-keep class com.sun.jna.** { *; }
-keep class * implements com.sun.jna.** { *; }
-keep class com.goterl.lazysodium.** { *; }
-dontwarn java.awt.**
-dontwarn com.sun.jna.**
# kotlinx.serialization
-keepattributes *Annotation*, InnerClasses
-keepclassmembers @kotlinx.serialization.Serializable class com.bexaplus.simping.** {
    *** Companion;
    kotlinx.serialization.KSerializer serializer(...);
}
